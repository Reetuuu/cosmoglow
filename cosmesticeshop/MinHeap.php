<?php
class MinHeap {
    private $heap = [];

    // Insert item with score
    public function insert($item, $score) {
        $this->heap[] = ['item' => $item, 'score' => $score];
        $this->bubbleUp(count($this->heap) - 1);
    }

    // Remove and return the smallest (min) item
    public function extractMin() {
        if (empty($this->heap)) return null;

        $min = $this->heap[0];
        $last = array_pop($this->heap);

        if (!empty($this->heap)) {
            $this->heap[0] = $last;
            $this->bubbleDown(0);
        }

        return $min['item'];
    }

    // Get current min without removing
    public function getMin() {
        return !empty($this->heap) ? $this->heap[0] : null;
    }

    public function size() {
        return count($this->heap);
    }

    // Bubble up to maintain min-heap property
    private function bubbleUp($index) {
        $parent = (int)(($index - 1) / 2);
        if ($parent >= 0 && $this->heap[$index]['score'] < $this->heap[$parent]['score']) {
            [$this->heap[$index], $this->heap[$parent]] = [$this->heap[$parent], $this->heap[$index]];
            $this->bubbleUp($parent);
        }
    }

    // Bubble down to maintain min-heap property
    private function bubbleDown($index) {
        $smallest = $index;
        $left = 2 * $index + 1;
        $right = 2 * $index + 2;

        if ($left < count($this->heap) && $this->heap[$left]['score'] < $this->heap[$smallest]['score']) {
            $smallest = $left;
        }
        if ($right < count($this->heap) && $this->heap[$right]['score'] < $this->heap[$smallest]['score']) {
            $smallest = $right;
        }

        if ($smallest !== $index) {
            [$this->heap[$index], $this->heap[$smallest]] = [$this->heap[$smallest], $this->heap[$index]];
            $this->bubbleDown($smallest);
        }
    }

    // Get all items sorted descending (for display)
    public function getTopK() {
        $result = [];
        $temp = $this->heap;
        usort($temp, function($a, $b) { return $b['score'] <=> $a['score']; });
        foreach ($temp as $entry) {
            $result[] = $entry['item'];
        }
        return $result;
    }
}
?>