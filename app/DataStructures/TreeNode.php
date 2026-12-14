<?php

namespace App\DataStructures;

class TreeNode
{
    /** @var TreeNode[] */
    private array $children = [];
    private ?TreeNode $parent = null;

    public function __construct(
        public int|string $id,
        public string $label,
        public mixed $data = null,
    ) {
    }

    public function addChild(TreeNode $child): TreeNode
    {
        $child->parent = $this;
        $this->children[] = $child;
        return $child;
    }

    public function children(): array
    {
        return $this->children;
    }

    /** Rekursif: cari node berdasarkan id (DFS). */
    public function find(int|string $id): ?TreeNode
    {
        if ($this->id === $id) {
            return $this;
        }
        foreach ($this->children as $anak) {
            $hasil = $anak->find($id);
            if ($hasil !== null) {
                return $hasil;
            }
        }
        return null;
    }

    /** Rekursif: jumlahkan nilai fungsi $nilai di node ini dan semua keturunannya. */
    public function sum(callable $nilai): int
    {
        $total = (int) $nilai($this);
        foreach ($this->children as $anak) {
            $total += $anak->sum($nilai);
        }
        return $total;
    }

    /** Rekursif: tinggi pohon (daun = 0). */
    public function height(): int
    {
        if (count($this->children) === 0) {
            return 0;
        }
        $maks = 0;
        foreach ($this->children as $anak) {
            $maks = max($maks, $anak->height());
        }
        return 1 + $maks;
    }

    /** Rekursif: ubah seluruh pohon menjadi array bersarang. */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'data' => $this->data,
            'children' => array_map(fn ($a) => $a->toArray(), $this->children),
        ];
    }
}