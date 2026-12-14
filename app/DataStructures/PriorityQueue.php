<?php

namespace App\DataStructures;

class PriorityQueue
{
    private array $items = [];

    /** Prioritas lebih besar didahulukan. Prioritas sama: yang masuk lebih dulu (FIFO). */
    public function enqueue(mixed $data, int $prioritas): void
    {
        $node = ['data' => $data, 'prioritas' => $prioritas];
        $pos = 0;
        $n = count($this->items);
        while ($pos < $n && $this->items[$pos]['prioritas'] >= $prioritas) {
            $pos++;
        }
        array_splice($this->items, $pos, 0, [$node]);
    }

    public function dequeue(): mixed
    {
        if ($this->isEmpty()) {
            return null;
        }
        $node = array_shift($this->items);
        return $node['data'];
    }

    public function peek(): mixed
    {
        return $this->isEmpty() ? null : $this->items[0]['data'];
    }

    public function isEmpty(): bool
    {
        return count($this->items) === 0;
    }

    public function size(): int
    {
        return count($this->items);
    }

    public function toArray(): array
    {
        return array_map(fn ($n) => $n['data'], $this->items);
    }
}