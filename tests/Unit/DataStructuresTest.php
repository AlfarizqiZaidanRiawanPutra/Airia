<?php

namespace Tests\Unit;

use App\DataStructures\DoublyLinkedList;
use App\DataStructures\Graph;
use App\DataStructures\PriorityQueue;
use App\DataStructures\Stack;
use App\DataStructures\TreeNode;
use PHPUnit\Framework\TestCase;

class DataStructuresTest extends TestCase
{
    public function test_stack_lifo(): void
    {
        $s = new Stack();
        $s->push('a');
        $s->push('b');
        $this->assertSame('b', $s->peek());
        $this->assertSame('b', $s->pop());
        $this->assertSame('a', $s->pop());
        $this->assertNull($s->pop());
        $this->assertTrue($s->isEmpty());
    }

    public function test_queue_prioritas_lalu_fifo(): void
    {
        $q = new PriorityQueue();
        $q->enqueue('biasa-1', 1);
        $q->enqueue('rentan', 2);
        $q->enqueue('biasa-2', 1);
        $this->assertSame('rentan', $q->dequeue());
        $this->assertSame('biasa-1', $q->dequeue());
        $this->assertSame('biasa-2', $q->dequeue());
        $this->assertNull($q->dequeue());
    }

    public function test_linked_list_sisip_hapus_cari(): void
    {
        $l = new DoublyLinkedList();
        $l->append('A');
        $l->append('C');
        $l->insertAt(1, 'B');
        $this->assertSame(['A', 'B', 'C'], $l->toArray());
        $this->assertSame('B', $l->removeAt(1));
        $this->assertSame(['A', 'C'], $l->toArray());
        $this->assertSame(1, $l->search(fn ($x) => $x === 'C'));
        $this->assertNull($l->search(fn ($x) => $x === 'Z'));
        $this->assertSame(2, $l->count());
    }

    public function test_tree_rekursif(): void
    {
        $rt = new TreeNode(1, 'RT 01');
        $g1 = $rt->addChild(new TreeNode(2, 'Gang Mawar'));
        $g1->addChild(new TreeNode(3, 'Rumah 1', 2));
        $g1->addChild(new TreeNode(4, 'Rumah 2', 3));
        $rt->addChild(new TreeNode(5, 'Gang Melati'))->addChild(new TreeNode(6, 'Rumah 3', 4));

        $hitung = fn ($n) => is_int($n->data) ? $n->data : 0;
        $this->assertSame(9, $rt->sum($hitung));
        $this->assertSame(5, $g1->sum($hitung));
        $this->assertSame('Rumah 3', $rt->find(6)->label);
        $this->assertNull($rt->find(99));
        $this->assertSame(2, $rt->height());
    }

    public function test_graph_dijkstra_dan_rute(): void
    {
        $g = new Graph();
        $g->addEdge(1, 2, 4);
        $g->addEdge(1, 3, 1);
        $g->addEdge(3, 2, 2);
        $g->addEdge(2, 4, 1);

        $r = $g->dijkstra(1, 4);
        $this->assertSame([1, 3, 2, 4], $r['path']);
        $this->assertSame(4, $r['distance']);
        $this->assertNull($g->dijkstra(1, 99));

        $rute = $g->nearestNeighborRoute(1, [4, 3]);
        $this->assertSame([3, 4], $rute['urutan']);
        $this->assertSame(4, $rute['total']);
    }

        public function test_graph_rute_berurutan_dan_pembanding(): void
    {
        // Depot 1; cabang A: 1-2-3; cabang B: 1-4 (semua ruas berjarak 1)
        $g = new Graph();
        $g->addEdge(1, 2, 1);
        $g->addEdge(2, 3, 1);
        $g->addEdge(1, 4, 1);

        // Urutan antrean 3, 4, 2 (bolak-balik antar cabang)
        $biasa = $g->rute(1, [3, 4, 2]);
        $this->assertSame(8, $biasa['total']);
        $this->assertSame([1, 2, 3, 2, 1, 4, 1, 2, 1], $biasa['jalur']);
        $this->assertSame(7, $g->rute(1, [3, 4, 2], false)['total']);

        // Tujuan terdekat berikutnya: 4, 2, 3 -> lebih pendek
        $nn = $g->nearestNeighborRoute(1, [3, 4, 2]);
        $this->assertSame([4, 2, 3], $nn['urutan']);
        $this->assertSame(6, $g->rute(1, $nn['urutan'])['total']);

        // Tujuan yang tidak ada di graf
        $this->assertNull($g->rute(1, [99]));
    }
}