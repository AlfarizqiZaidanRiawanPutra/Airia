<?php

namespace App\DataStructures;

class DoublyLinkedList
{
    private ?ListNode $head = null;
    private ?ListNode $tail = null;
    private int $size = 0;

    public function append(mixed $data): void
    {
        $node = new ListNode($data, null, $this->tail);
        if ($this->tail) {
            $this->tail->next = $node;
        } else {
            $this->head = $node;
        }
        $this->tail = $node;
        $this->size++;
    }

    public function prepend(mixed $data): void
    {
        $node = new ListNode($data, $this->head, null);
        if ($this->head) {
            $this->head->prev = $node;
        } else {
            $this->tail = $node;
        }
        $this->head = $node;
        $this->size++;
    }

    public function insertAt(int $index, mixed $data): bool
    {
        if ($index < 0 || $index > $this->size) {
            return false;
        }
        if ($index === 0) {
            $this->prepend($data);
            return true;
        }
        if ($index === $this->size) {
            $this->append($data);
            return true;
        }
        $cur = $this->nodeAt($index);
        $node = new ListNode($data, $cur, $cur->prev);
        $cur->prev->next = $node;
        $cur->prev = $node;
        $this->size++;
        return true;
    }

    public function removeAt(int $index): mixed
    {
        if ($index < 0 || $index >= $this->size) {
            return null;
        }
        $node = $this->nodeAt($index);
        if ($node->prev) {
            $node->prev->next = $node->next;
        } else {
            $this->head = $node->next;
        }
        if ($node->next) {
            $node->next->prev = $node->prev;
        } else {
            $this->tail = $node->prev;
        }
        $this->size--;
        return $node->data;
    }

    /** Kembalikan indeks elemen pertama yang cocok dengan fungsi $cocok, atau null. */
    public function search(callable $cocok): ?int
    {
        $i = 0;
        for ($cur = $this->head; $cur !== null; $cur = $cur->next, $i++) {
            if ($cocok($cur->data)) {
                return $i;
            }
        }
        return null;
    }

    public function get(int $index): mixed
    {
        return ($index < 0 || $index >= $this->size) ? null : $this->nodeAt($index)->data;
    }

    public function count(): int
    {
        return $this->size;
    }

    public function toArray(): array
    {
        $out = [];
        for ($cur = $this->head; $cur !== null; $cur = $cur->next) {
            $out[] = $cur->data;
        }
        return $out;
    }

    private function nodeAt(int $index): ?ListNode
    {
        $cur = $this->head;
        for ($i = 0; $i < $index; $i++) {
            $cur = $cur->next;
        }
        return $cur;
    }
}