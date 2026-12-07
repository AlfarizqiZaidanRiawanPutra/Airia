<?php

namespace App\DataStructures;

class Stack
{
    private array $items = [];
    private int $top = -1;

    public function push(mixed $item): void
    {
        $this->items[++$this->top] = $item;
    }

    public function pop(): mixed
    {
        if ($this->isEmpty()) {
            return null;
        }
        $item = $this->items[$this->top];
        unset($this->items[$this->top]);
        $this->top--;
        return $item;
    }

    public function peek(): mixed
    {
        return $this->isEmpty() ? null : $this->items[$this->top];
    }

    public function isEmpty(): bool
    {
        return $this->top < 0;
    }

    public function size(): int
    {
        return $this->top + 1;
    }

    /** Elemen teratas muncul lebih dulu. */
    public function toArray(): array
    {
        $out = [];
        for ($i = $this->top; $i >= 0; $i--) {
            $out[] = $this->items[$i];
        }
        return $out;
    }
}