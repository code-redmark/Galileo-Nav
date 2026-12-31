import assert from 'node:assert/strict';
import test from 'node:test';
import { createNavigationGraph, findShortestPath } from '../../resources/js/navigation-graph.js';

const graphData = {
    nodes: [
        { id: 'start', x: 10, y: 20, locale: 'room-start', floor: '0' },
        { id: 'corridor', x: 30, y: 20, floor: '0' },
        { id: 'destination', x: 50, y: 20, locale: 'room-destination', floor: '1' },
        { id: 'isolated', x: 70, y: 20, floor: '2' },
    ],
    edges: [
        {
            id: 'start-corridor',
            from: 'start',
            to: 'corridor',
            weight: 8,
            status: 'piantina',
            geometry: { x1: 10, y1: 20, x2: 11, y2: 20 },
        },
        {
            id: 'corridor-destination',
            from: 'corridor',
            to: 'destination',
            status: 'piantina',
            geometry: { x1: 0, y1: 0, x2: 3, y2: 4 },
        },
        {
            id: 'direct',
            from: 'start',
            to: 'destination',
            weight: 11,
            status: 'piantina',
            geometry: { x1: 10, y1: 20, x2: 50, y2: 20 },
        },
    ],
};

test('constructs a multigraph with the source attributes and derived geometry weight', () => {
    const graph = createNavigationGraph(graphData);

    assert.equal(graph.type, 'undirected');
    assert.equal(graph.multi, true);
    assert.equal(graph.order, 4);
    assert.equal(graph.size, 3);
    assert.equal(graph.getNodeAttribute('start', 'locale'), 'room-start');
    assert.equal(graph.getNodeAttribute('destination', 'floor'), '1');
    assert.deepEqual(graph.getEdgeAttribute('corridor-destination', 'geometry'), {
        x1: 0,
        y1: 0,
        x2: 3,
        y2: 4,
    });
    assert.equal(graph.getEdgeAttribute('corridor-destination', 'routingWeight'), 5);
    assert.equal(graph.getEdgeAttribute('corridor-destination', 'weight'), undefined);
    assert.equal(graphData.edges[1].weight, undefined);
});

test('uses Dijkstra weights and returns the route across floors without changing the graph', () => {
    const graph = createNavigationGraph(graphData);
    const path = findShortestPath(graph, 'start', 'destination');

    assert.deepEqual(path, ['start', 'destination']);
    assert.equal(graph.hasUndirectedEdge(path[0], path[1]), true);
    assert.deepEqual(
        path.map((nodeId) => graph.getNodeAttribute(nodeId, 'floor')),
        ['0', '1'],
    );
    assert.equal(graph.size, 3);
});

test('uses geometry-derived costs when an edge has no declared weight', () => {
    const graph = createNavigationGraph({
        ...graphData,
        edges: graphData.edges.filter((edge) => edge.id !== 'direct'),
    });

    assert.deepEqual(findShortestPath(graph, 'start', 'destination'), ['start', 'corridor', 'destination']);
});

test('returns null for unreachable or missing nodes', () => {
    const graph = createNavigationGraph(graphData);

    assert.equal(findShortestPath(graph, 'start', 'isolated'), null);
    assert.equal(findShortestPath(graph, 'start', 'missing'), null);
});

test('creates an independent graph instance for each building load', () => {
    const firstGraph = createNavigationGraph(graphData);
    const secondGraph = createNavigationGraph({
        nodes: [{ id: 'other-building-node', x: 0, y: 0 }],
        edges: [],
    });

    assert.notEqual(firstGraph, secondGraph);
    assert.equal(secondGraph.hasNode('start'), false);
    assert.equal(firstGraph.hasNode('other-building-node'), false);
});

test('rejects graph edges that reference missing nodes', () => {
    assert.throws(
        () => createNavigationGraph({
            nodes: [{ id: 'start', x: 0, y: 0 }],
            edges: [{
                from: 'start',
                to: 'missing',
                status: 'piantina',
                geometry: { x1: 0, y1: 0, x2: 1, y2: 1 },
            }],
        }),
        /references an unknown node/,
    );
});
