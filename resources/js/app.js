import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const mapPanel = document.querySelector('[data-classroom-map-panel]');

if (mapPanel instanceof HTMLElement) {
    void initializeClassroomMap(mapPanel);
}

async function initializeClassroomMap(panel) {
    const status = panel.querySelector('[data-map-status]');
    const mapElement = panel.querySelector('[data-leaflet-map]');
    const floorSelector = panel.querySelector('[data-map-floor-selector]');
    const { building, classroomId, svgUrl, graphUrl } = panel.dataset;

    if (!status || !mapElement || !floorSelector) {
        console.error('The classroom map panel is missing required elements.');

        return;
    }

    if (!building || !classroomId || !svgUrl || !graphUrl) {
        status.textContent = 'The classroom map data is incomplete.';

        return;
    }

    let svgMarkup;
    let navigationGraph;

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

        [svgMarkup, navigationGraph] = await Promise.all([
            svgResponse.text(),
            graphResponse.json(),
        ]);
    } catch (error) {
        console.error('Unable to load the classroom map data.', error);
        status.textContent = `The floor plan or navigation data for ${building} could not be loaded.`;

        return;
    }

    if (!isNavigationGraph(navigationGraph)) {
        console.error('The navigation graph has an invalid format.');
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

            if (!viewBox || viewBox.length !== 4 || !viewBox.every(Number.isFinite) || viewBox[2] <= 0 || viewBox[3] <= 0) {
                return null;
            }

            return {
                id: element.getAttribute('data-piano'),
                name: element.getAttribute('data-nome') || `Floor ${element.getAttribute('data-piano')}`,
                viewBoxText,
                x: viewBox[0],
                y: viewBox[1],
                width: viewBox[2],
                height: viewBox[3],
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
    const floorById = new Map(floors.map((floor) => [floor.id, floor]));

    floorSelector.replaceChildren(...floors.map((floor) => {
        const option = document.createElement('option');
        option.value = floor.id;
        option.textContent = floor.name;

        return option;
    }));
    floorSelector.value = firstFloor.id;
    map.fitBounds(initialBounds, { animate: false });
    mapElement.dispatchEvent(new CustomEvent('galileo:navigation-graph-loaded', {
        bubbles: true,
        detail: {
            building,
            graph: navigationGraph,
            map,
        },
    }));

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
        const floorElement = room.closest('g.piano[data-piano]');
        const floor = floorElement ? floorById.get(floorElement.getAttribute('data-piano')) : null;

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

    function showFloor(floor, centerRoom = false) {
        setSvgFloor(svg, floor);

        const bounds = createBounds(floor);
        overlay.setBounds(bounds);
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
}

function setSvgFloor(svg, floor) {
    svg.setAttribute('viewBox', floor.viewBoxText);
    svg.setAttribute('width', String(floor.width));
    svg.setAttribute('height', String(floor.height));
    svg.setAttribute('preserveAspectRatio', 'xMidYMid meet');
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
        && Number.isFinite(node.y));
    const edgesAreValid = graph.edges.every((edge) => edge !== null
        && typeof edge === 'object'
        && typeof edge.from === 'string'
        && typeof edge.to === 'string'
        && typeof edge.status === 'string'
        && edge.geometry !== null
        && typeof edge.geometry === 'object'
        && ['x1', 'y1', 'x2', 'y2'].every((coordinate) => Number.isFinite(edge.geometry[coordinate]))
        && (edge.weight === undefined || Number.isFinite(edge.weight)));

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
