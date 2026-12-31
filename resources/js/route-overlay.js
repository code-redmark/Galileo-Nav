export function drawRouteOverlay(svg, routeSvg, graph, path, floorById) {
    const rootMatrix = svg.getScreenCTM();

    if (!rootMatrix || rootMatrix.a * rootMatrix.d - rootMatrix.b * rootMatrix.c === 0) {
        return false;
    }

    const rootInverse = rootMatrix.inverse();
    const points = path.map((nodeId) => {
        const node = graph.getNodeAttributes(nodeId);
        const floor = floorById.get(node.floor);
        const floorMatrix = floor?.element.getScreenCTM();

        if (!floorMatrix) {
            return null;
        }

        // Convert floor-local graph coordinates to the public SVG root coordinate system.
        const point = new DOMPoint(node.x, node.y)
            .matrixTransform(floorMatrix)
            .matrixTransform(rootInverse);

        if (!Number.isFinite(point.x) || !Number.isFinite(point.y)) {
            return null;
        }

        return {
            x: point.x,
            y: point.y,
            floorId: floor.id,
        };
    });

    if (points.some((point) => point === null)) {
        return false;
    }

    for (let index = 0; index < points.length - 1; index++) {
        const point = points[index];
        const nextPoint = points[index + 1];

        appendRouteSegment(routeSvg, svg.namespaceURI, point, nextPoint, point.floorId !== nextPoint.floorId);
    }

    points.forEach((point, index) => {
        const isFloorTransition = (index > 0 && points[index - 1].floorId !== point.floorId)
            || (index < points.length - 1 && points[index + 1].floorId !== point.floorId);

        if (isFloorTransition) {
            appendRouteCircle(routeSvg, svg.namespaceURI, point, 22, '#f59e0b', '#ffffff', 6);
        }

        const fill = index === 0 ? '#16a34a' : index === points.length - 1 ? '#dc2626' : '#4f46e5';

        appendRouteCircle(routeSvg, svg.namespaceURI, point, 13, fill, '#ffffff', 5);
    });

    return true;
}

function appendRouteSegment(routeSvg, namespace, start, end, crossesFloors) {
    const points = `${start.x},${start.y} ${end.x},${end.y}`;

    for (const [color, width] of [['#ffffff', 18], ['#4f46e5', 10]]) {
        const line = document.createElementNS(namespace, 'polyline');
        line.setAttribute('points', points);
        line.setAttribute('fill', 'none');
        line.setAttribute('stroke', color);
        line.setAttribute('stroke-width', String(width));
        line.setAttribute('stroke-linecap', 'round');
        line.setAttribute('stroke-linejoin', 'round');
        if (crossesFloors) {
            line.setAttribute('stroke-dasharray', '14 10');
        }
        routeSvg.append(line);
    }
}

function appendRouteCircle(routeSvg, namespace, point, radius, fill, stroke, strokeWidth) {
    const circle = document.createElementNS(namespace, 'circle');
    circle.setAttribute('cx', String(point.x));
    circle.setAttribute('cy', String(point.y));
    circle.setAttribute('r', String(radius));
    circle.setAttribute('fill', fill);
    circle.setAttribute('stroke', stroke);
    circle.setAttribute('stroke-width', String(strokeWidth));
    routeSvg.append(circle);
}
