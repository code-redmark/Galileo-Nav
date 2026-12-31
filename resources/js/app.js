import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { createNavigationGraph, findShortestPath } from './navigation-graph.js';
import { drawRouteOverlay } from './route-overlay.js';

const mapPanel = document.querySelector('[data-classroom-map-panel]');

if (mapPanel instanceof HTMLElement) {
    void initializeClassroomMap(mapPanel);
}

async function initializeClassroomMap(panel) {
    const status = panel.querySelector('[data-map-status]');
    const mapElement = panel.querySelector('[data-leaflet-map]');
    const floorSelector = panel.querySelector('[data-map-floor-selector]');
    const routeStartSelector = panel.querySelector('[data-route-start-selector]');
    const routeDestinationSelector = panel.querySelector('[data-route-destination-selector]');
    const routeStatus = panel.querySelector('[data-route-status]');
    const clearRouteButton = panel.querySelector('[data-route-clear]');
    const { building, classroomId, svgUrl, graphUrl } = panel.dataset;

    if (!status || !mapElement || !floorSelector || !routeStartSelector
        || !routeDestinationSelector || !routeStatus || !clearRouteButton) {
        console.error('The classroom map panel is missing required elements.');

        return;
    }

    if (!building || !classroomId || !svgUrl || !graphUrl) {
        status.textContent = 'The classroom map data is incomplete.';

        return;
    }

    let svgMarkup;
    let navigationGraphData;

    try {
        const [svgResponse, graphResponse] = await Promise.all([
            fetch(svgUrl, {
                headers: {
                    Accept: 'image/svg+xml',
                },
            }),
            fetch(graphUrl, {
                headers: {
                    Accept: 'application/json',
                },
            }),
        ]);

        if (!svgResponse.ok) {
            status.textContent = `The floor plan for ${building} is not available yet.`;

            return;
        }

        if (!graphResponse.ok) {
            status.textContent = `Navigation data for ${building} could not be loaded.`;

            return;
        }

        [svgMarkup, navigationGraphData] = await Promise.all([
            svgResponse.text(),
            graphResponse.json(),
        ]);
    } catch (error) {
        console.error('Unable to load the classroom map data.', error);
        status.textContent = `The floor plan or navigation data for ${building} could not be loaded.`;

        return;
    }

    if (!isNavigationGraph(navigationGraphData)) {
        console.error('The navigation graph has an invalid format.');
        status.textContent = `Navigation data for ${building} could not be read.`;

        return;
    }

    let navigationGraph;

    try {
        navigationGraph = createNavigationGraph(navigationGraphData);
    } catch (error) {
        console.error('Unable to construct the navigation graph.', error);
        status.textContent = `Navigation data for ${building} could not be read.`;

        return;
    }

    const parsedDocument = new DOMParser().parseFromString(svgMarkup, 'image/svg+xml');

    if (parsedDocument.querySelector('parsererror') || parsedDocument.documentElement.localName !== 'svg') {
        status.textContent = 'The floor plan could not be read.';

        return;
    }

    const svg = document.importNode(parsedDocument.documentElement, true);

    if (svg.getAttribute('data-sede') !== building) {
        status.textContent = 'The floor plan does not match the classroom building.';

        return;
    }

    const floors = Array.from(svg.querySelectorAll('g.piano[data-piano][data-viewbox]'))
        .map((element) => {
            const viewBoxText = element.getAttribute('data-viewbox');
            const viewBox = viewBoxText?.trim().split(/\s+/).map(Number);
            const id = element.getAttribute('data-piano');

            if (!id || !viewBox || viewBox.length !== 4
                || !viewBox.every(Number.isFinite) || viewBox[2] <= 0 || viewBox[3] <= 0) {
                return null;
            }

            return {
                id,
                name: element.getAttribute('data-nome') || `Floor ${element.getAttribute('data-piano')}`,
                viewBoxText,
                x: viewBox[0],
                y: viewBox[1],
                width: viewBox[2],
                height: viewBox[3],
                element,
            };
        })
        .filter((floor) => floor !== null);

    if (floors.length === 0) {
        status.textContent = 'No floor information is available in this map.';

        return;
    }

    const firstFloor = floors[0];
    setSvgFloor(svg, firstFloor);

    const createBounds = (floor) => L.latLngBounds(
        [0, 0],
        [floor.height, floor.width],
    );
    const initialBounds = createBounds(firstFloor);
    const map = L.map(mapElement, {
        crs: L.CRS.Simple,
        minZoom: -2,
        maxZoom: 2,
        zoomSnap: 0.25,
        attributionControl: false,
    });
    const overlay = L.svgOverlay(svg, initialBounds, {
        interactive: false,
    }).addTo(map);
    const routeSvg = document.createElementNS(svg.namespaceURI, 'svg');
    routeSvg.setAttribute('aria-hidden', 'true');
    routeSvg.style.pointerEvents = 'none';
    setSvgFloor(routeSvg, firstFloor);
    const routeOverlay = L.svgOverlay(routeSvg, initialBounds, {
        interactive: false,
    }).addTo(map);
    const floorById = new Map(floors.map((floor) => [floor.id, floor]));

    floorSelector.replaceChildren(...floors.map((floor) => {
        const option = document.createElement('option');
        option.value = floor.id;
        option.textContent = floor.name;

        return option;
    }));
    populateRouteSelectors(
        routeStartSelector,
        routeDestinationSelector,
        navigationGraphData.nodes,
        svg,
        floorById,
        floors,
    );
    floorSelector.value = firstFloor.id;
    map.fitBounds(initialBounds, { animate: false });

    const dataId = classroomDataId(classroomId);
    const matchingRooms = dataId === null
        ? []
        : Array.from(svg.querySelectorAll('g.locale[data-id]'))
            .filter((room) => room.getAttribute('data-sede') === building
                && room.getAttribute('data-id') === dataId);

    if (matchingRooms.length === 0) {
        status.textContent = `Classroom ${classroomId} was not found in the ${building} floor plan.`;
    } else if (matchingRooms.length > 1) {
        status.textContent = `Classroom ${classroomId} is ambiguous in the ${building} floor plan.`;
    } else {
        const room = matchingRooms[0];
        const destinationNode = navigationGraphData.nodes.find((node) => node.locale === room.id);
        const floorElement = room.closest('g.piano[data-piano]');
        const floor = floorElement ? floorById.get(floorElement.getAttribute('data-piano')) : null;

        if (destinationNode) {
            routeDestinationSelector.value = destinationNode.id;
        }

        if (!floor) {
            status.textContent = `The floor for classroom ${classroomId} could not be determined.`;
        } else {
            room.classList.add('selezionato');
            showFloor(floor, true);
        }
    }

    floorSelector.addEventListener('change', () => {
        const floor = floorById.get(floorSelector.value);

        if (floor) {
            showFloor(floor);
        }
    });

    routeStartSelector.addEventListener('change', updateRoute);
    routeDestinationSelector.addEventListener('change', updateRoute);
    clearRouteButton.addEventListener('click', () => {
        routeStartSelector.value = '';
        routeDestinationSelector.value = '';
        updateRoute();
    });
    updateRoute();

    mapElement.dispatchEvent(new CustomEvent('galileo:navigation-graph-loaded', {
        bubbles: true,
        detail: {
            building,
            graph: navigationGraphData,
            navigationGraph,
            map,
        },
    }));

    function showFloor(floor, centerRoom = false) {
        setSvgFloor(svg, floor);
        setSvgFloor(routeSvg, floor);

        const bounds = createBounds(floor);
        overlay.setBounds(bounds);
        routeOverlay.setBounds(bounds);
        map.invalidateSize({ pan: false });
        map.fitBounds(bounds, { animate: false });
        floorSelector.value = floor.id;

        if (!centerRoom) {
            status.textContent = floor.name;

            return;
        }

        const room = matchingRooms[0];

        requestAnimationFrame(() => {
            const roomBounds = room.getBBox();
            const roomMatrix = room.getScreenCTM();
            const svgMatrix = svg.getScreenCTM();

            if (!roomMatrix || !svgMatrix) {
                status.textContent = `Classroom ${classroomId} could not be centered.`;

                return;
            }

            const roomCenter = new DOMPoint(
                roomBounds.x + roomBounds.width / 2,
                roomBounds.y + roomBounds.height / 2,
            )
                .matrixTransform(roomMatrix)
                .matrixTransform(svgMatrix.inverse());
            const x = roomCenter.x - floor.x;
            const y = roomCenter.y - floor.y;
            const zoom = Math.min(map.getMaxZoom(), map.getBoundsZoom(bounds) + 0.75);

            map.setView([floor.height - y, x], zoom, { animate: false });
            status.textContent = `${room.getAttribute('data-nome') || classroomId} · ${floor.name}`;
        });
    }

    function updateRoute() {
        routeSvg.replaceChildren();

        const source = routeStartSelector.value;
        const destination = routeDestinationSelector.value;
        clearRouteButton.disabled = source === '' && destination === '';

        if (source === '' || destination === '') {
            routeStatus.textContent = 'Choose a starting location and a destination to calculate a route.';

            return;
        }

        if (!navigationGraph.hasNode(source) || !navigationGraph.hasNode(destination)) {
            routeStatus.textContent = `A selected location is not available in the ${building} map.`;

            return;
        }

        const path = findShortestPath(navigationGraph, source, destination);

        if (path === null) {
            routeStatus.textContent = 'No route connects these locations in this building.';

            return;
        }

        if (!drawRouteOverlay(svg, routeSvg, navigationGraph, path, floorById)) {
            routeStatus.textContent = 'The route was found, but it could not be aligned with the floor plan.';

            return;
        }

        const floorNames = [...new Set(path.map((nodeId) => {
            const floorId = navigationGraph.getNodeAttribute(nodeId, 'floor');

            return floorById.get(floorId)?.name || (floorId ? `Floor ${floorId}` : 'Unknown floor');
        }))];
        const sourceLabel = routeStartSelector.selectedOptions[0]?.textContent || 'Starting location';
        const destinationLabel = routeDestinationSelector.selectedOptions[0]?.textContent || 'Destination';

        routeStatus.textContent = `Route found: ${sourceLabel} → ${destinationLabel}. Floors: ${floorNames.join(', ')}.`;
    }
}

function setSvgFloor(svg, floor) {
    svg.setAttribute('viewBox', floor.viewBoxText);
    svg.setAttribute('width', String(floor.width));
    svg.setAttribute('height', String(floor.height));
    svg.setAttribute('preserveAspectRatio', 'xMidYMid meet');
}

function populateRouteSelectors(startSelector, destinationSelector, nodes, svg, floorById, floors) {
    const metadataById = new Map(Array.from(svg.querySelectorAll('g.locale[id]'), (element) => [
        element.id,
        element.getAttribute('data-nome'),
    ]));
    const floorOrder = new Map(floors.map((floor, index) => [floor.id, index]));
    const sortedNodes = [...nodes].sort((first, second) => {
        const floorDifference = (floorOrder.get(first.floor) ?? Number.MAX_SAFE_INTEGER)
            - (floorOrder.get(second.floor) ?? Number.MAX_SAFE_INTEGER);

        if (floorDifference !== 0) {
            return floorDifference;
        }

        const firstLabel = metadataById.get(first.locale) || '';
        const secondLabel = metadataById.get(second.locale) || '';

        return firstLabel.localeCompare(secondLabel) || first.id.localeCompare(second.id);
    });
    const labelCounts = new Map();
    const labeledNodes = sortedNodes.map((node) => {
        const floorName = floorById.get(node.floor)?.name || (node.floor ? `Floor ${node.floor}` : 'Unknown floor');
        const roomName = metadataById.get(node.locale);
        const label = `${roomName || `Waypoint (${Math.round(node.x)}, ${Math.round(node.y)})`} · ${floorName}`;

        labelCounts.set(label, (labelCounts.get(label) || 0) + 1);

        return { node, label };
    });
    const labelIndexes = new Map();
    const options = labeledNodes.map(({ node, label }) => {
        const occurrence = (labelIndexes.get(label) || 0) + 1;
        labelIndexes.set(label, occurrence);

        const option = document.createElement('option');
        option.value = node.id;
        option.textContent = labelCounts.get(label) > 1 ? `${label} · route point ${occurrence}` : label;

        return option;
    });
    const createPlaceholder = (label) => {
        const option = document.createElement('option');
        option.value = '';
        option.textContent = label;

        return option;
    };

    startSelector.replaceChildren(createPlaceholder('Select a starting location'), ...options);
    destinationSelector.replaceChildren(createPlaceholder('Select a destination'), ...options.map((option) => option.cloneNode(true)));
}

function isNavigationGraph(graph) {
    if (graph === null || typeof graph !== 'object'
        || !Array.isArray(graph.nodes) || !Array.isArray(graph.edges)) {
        return false;
    }

    const nodesAreValid = graph.nodes.every((node) => node !== null
        && typeof node === 'object'
        && typeof node.id === 'string'
        && Number.isFinite(node.x)
        && Number.isFinite(node.y)
        && (node.locale === undefined || typeof node.locale === 'string')
        && (node.floor === undefined || typeof node.floor === 'string'));
    const edgesAreValid = graph.edges.every((edge) => edge !== null
        && typeof edge === 'object'
        && typeof edge.from === 'string'
        && typeof edge.to === 'string'
        && typeof edge.status === 'string'
        && (edge.id === undefined || typeof edge.id === 'string')
        && (edge.floor === undefined || typeof edge.floor === 'string')
        && edge.geometry !== null
        && typeof edge.geometry === 'object'
        && ['x1', 'y1', 'x2', 'y2'].every((coordinate) => Number.isFinite(edge.geometry[coordinate]))
        && (edge.weight === undefined || (Number.isFinite(edge.weight) && edge.weight >= 0)));

    return nodesAreValid && edgesAreValid;
}

function classroomDataId(classroomId) {
    if (classroomId.startsWith('C-')) {
        return classroomId.length > 2 ? classroomId.slice(2) : null;
    }

    if (classroomId.startsWith('C')) {
        return classroomId.length > 1 ? classroomId.slice(1) : null;
    }

    return classroomId.length > 0 ? classroomId : null;
}
