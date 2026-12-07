<?php

namespace App\DataStructures;

class ListNode
{
    public function __construct(
        public mixed $data,
        public ?ListNode $next = null,
        public ?ListNode $prev = null,
    ) {
    }
}