<?php

/**
 *
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * @author - MaruselPlay
 * @link https://vk.com/maruselplay
 * @link https://github.com/MaruselPlay
 *
 *
 */

namespace pocketmine\level;

class UpdatePriorityQueue {

    /** @var array<int, int> Map of entity ID to current priority */
    private array $priorityMap = [];
    
    /** @var array<int, array<int>> Priority buckets (priority => array of IDs) */
    private array $priorityBuckets = [];
    
    /** @var int Current maximum priority in the queue */
    private int $maxPriority = 0;
    
    /** @var int Total number of elements in the queue */
    private int $size = 0;
    
    /** @var int Counter for tracking global increments */
    private int $globalIncrementCounter = 0;

    /**
     * Add or update an entity ID in the queue with priority 1
     */
    public function add(int $id): void {
        if(isset($this->priorityMap[$id])){
            $this->removeFromBucket($id, $this->priorityMap[$id]);
        } else {
            $this->size++;
        }
        
        $newPriority = 1 - $this->globalIncrementCounter;
        $this->priorityMap[$id] = $newPriority;
        $this->addToBucket($id, $newPriority);
    }

    /**
     * Remove a specific ID from the queue
     */
    public function remove(int $id): bool{
        if(!isset($this->priorityMap[$id])){
            return false;
        }
        
        $priority = $this->priorityMap[$id];
        $this->removeFromBucket($id, $priority);
        unset($this->priorityMap[$id]);
        $this->size--;
        
        if($priority === $this->maxPriority && empty($this->priorityBuckets[$priority])){
            $this->recalculateMaxPriority();
        }
        
        return true;
    }

    /**
     * Increment priority of all entities in the queue by 1
     */
    public function incrementAll(): void{
        $this->globalIncrementCounter++;
        $this->maxPriority++;
    }

    /**
     * Get and remove the ID with the highest priority
     */
    public function pop(): ?int{
        if($this->size === 0){
            return null;
        }

        while($this->maxPriority >= -$this->globalIncrementCounter){
            if(!empty($this->priorityBuckets[$this->maxPriority])){
                $id = array_pop($this->priorityBuckets[$this->maxPriority]);
                unset($this->priorityMap[$id]);
                $this->size--;
                
                if(empty($this->priorityBuckets[$this->maxPriority])){
                    $this->maxPriority--;
                }
                return $id;
            }
            $this->maxPriority--;
        }
        
        return null;
    }

    /**
     * Get the current size of the queue
     */
    public function size(): int{
        return $this->size;
    }

    /**
     * Check if an ID exists in the queue
     */
    public function contains(int $id): bool{
        return isset($this->priorityMap[$id]);
    }

    private function addToBucket(int $id, int $priority): void{
        if(!isset($this->priorityBuckets[$priority])){
            $this->priorityBuckets[$priority] = [];
        }
        $this->priorityBuckets[$priority][] = $id;
        
        if($priority > $this->maxPriority){
            $this->maxPriority = $priority;
        }
    }

    private function removeFromBucket(int $id, int $priority): void{
        if(isset($this->priorityBuckets[$priority])){
            $key = array_search($id, $this->priorityBuckets[$priority], true);
            if($key !== false){
                array_splice($this->priorityBuckets[$priority], $key, 1);
            }
        }
    }

    private function recalculateMaxPriority(): void{
        $this->maxPriority = 0;
        foreach($this->priorityBuckets as $priority => $bucket){
            if(!empty($bucket) && $priority > $this->maxPriority){
                $this->maxPriority = $priority;
            }
        }
    }
}