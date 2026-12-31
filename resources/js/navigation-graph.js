import { MultiUndirectedGraph } from 'graphology';
import { dijkstra } from 'graphology-shortest-path';

export function createNavigationGraph(data) {
    if (data === null || typeof data !== 'object'
        || !Array.isArray(data.nodes) || !Array.isArray(data.edges)) {
        throw new TypeError('The navigation graph must contain nodes and edges arrays.');
    }

    const graph = new MultiUndirectedGraph();

    for (const node of data.nodes) {
        if (node === null || typeof node !== 'object'
            || typeof node.id !== 'string' || node.id.length === 0
            || !Number.isFinite(node.x) || !Number.isFinite(node.y)
            || (node.locale !== undefined && typeof node.locale !== 'string')
            || (node.floor !== undefined && typeof node.floor !== 'string')) {
            throw new TypeError('The navigation graph contains an invalid node.');
        }

        graph.addNode(node.id, { ...node });
    }

    for (const [index, edge] of data.edges.entries()) {
        if (edge === null || typeof edge !== 'object'
            || typeof edge.from !== 'string' || typeof edge.to !== 'string'
            || typeof edge.status !== 'string'
            || (edge.id !== undefined && (typeof edge.id !== 'string' || edge.id.length === 0))
            || (edge.floor !== undefined && typeof edge.floor !== 'string')
            || edge.geometry === null || typeof edge.geometry !== 'object'
            || !['x1', 'y1', 'x2', 'y2'].every((coordinate) => Number.isFinite(edge.geometry[coordinate]))
            || (edge.weight !== undefined && (!Number.isFinite(edge.weight) || edge.weight < 0))) {
            throw new TypeError('The navigation graph contains an invalid edge.');
        }

        if (!graph.hasNode(edge.from) || !graph.hasNode(edge.to)) {
            throw new TypeError(`Graph edge [${edge.id ?? index}] references an unknown node.`);
        }

        const geometryLength = Math.hypot(
            edge.geometry.x2 - edge.geometry.x1,
            edge.geometry.y2 - edge.geometry.y1,
        );
        // Derive omitted costs from the SVG line instead of assigning an arbitrary constant.
        const routingWeight = edge.weight === undefined ? geometryLength : edge.weight;

        if (!Number.isFinite(routingWeight) || routingWeight < 0) {
            throw new TypeError(`Graph edge [${edge.id ?? index}] has an invalid routing weight.`);
        }

        graph.addUndirectedEdgeWithKey(
            edge.id ?? `generated-edge-${index}`,
            edge.from,
            edge.to,
            { ...edge, routingWeight },
        );
    }

    return graph;
}

export function findShortestPath(graph, source, target) {
    if (!graph || typeof graph.hasNode !== 'function'
        || typeof source !== 'string' || typeof target !== 'string'
        || !graph.hasNode(source) || !graph.hasNode(target)) {
        return null;
    }

    return dijkstra.bidirectional(
        graph,
        source,
        target,
        (_edge, attributes) => attributes.routingWeight,
    );
}
