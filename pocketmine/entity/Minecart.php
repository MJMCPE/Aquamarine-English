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
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\entity;

use pocketmine\block\Block;
use pocketmine\block\Rail;
use pocketmine\math\Math;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\network\mcpe\protocol\EntityEventPacket;
use pocketmine\entity\{Entity, Living, Human};
use pocketmine\Player;

class Minecart extends Vehicle {
    const NETWORK_ID = 84;

    const TYPE_NORMAL = 1;
    const TYPE_CHEST = 2;
    const TYPE_HOPPER = 3;
    const TYPE_TNT = 4;
    const TYPE_COMMAND_BLOCK = 5;

    const STATE_INITIAL = 0;
    const STATE_ON_RAIL = 1;
    const STATE_OFF_RAIL = 2;

    public float $height = 0.7;
    public float $width = 1;

    public float $drag = 0.1;
    public float $gravity = 0.5;

    public $isMoving = false;
    public $moveSpeed = 0.4;

    private $state = Minecart::STATE_INITIAL;
    private $direction = -1;
    private $directionToMove = -1;
    private $moovingTime = 0;
    private $moveVector = [];

    public function initEntity(){
      $this->setMaxHealth(6);
      $this->setHealth($this->getMaxHealth());
      $this->moveVector[Entity::NORTH] = new Vector3(-1, 0, 0);
      $this->moveVector[Entity::SOUTH] = new Vector3(1, 0, 0);
      $this->moveVector[Entity::EAST] = new Vector3(0, 0, -1);
      $this->moveVector[Entity::WEST] = new Vector3(0, 0, 1);
      parent::initEntity();
    }

    /**
     * @return string
     */
    public function getName() : string{
      return "Minecart";
    }

    /**
     * @return int
     */
    public function getType(): int{
      return self::TYPE_NORMAL;
    }

    /**
     * @param $currentTick
     *
     * @return bool
     */
    public function onUpdate($currentTick){
        if($this->closed === true) {
          return false;
        }

        $this->doGravity();

        if($this->isAlive()){
          if(($player = $this->getLinkedEntity()) instanceof Entity){
            if($this->state === Minecart::STATE_INITIAL){
              $this->checkIfOnRail();
            }elseif($this->state === Minecart::STATE_ON_RAIL){
              $hasUpdate = $this->forwardOnRail($player->getDirection());
            }
          }else{
            $this->doKnockback();
          }

          if($this->directionToMove !== -1){
            if($this->moovingTime > 0){
              if(($rail = $this->getCurrentRail()) !== null){
                $nextDirection = $this->getDirectionToMove($rail->getDamage(), $this->directionToMove);
                $direction = $this->moveVector[$nextDirection];
                $speed = $this->moveSpeed * ($this->moovingTime / 20);
                $this->move($direction->x * $speed, 0, $direction->z * $speed);
                $this->checkForVertical($rail->getDamage(), $nextDirection);
                $this->directionToMove = $nextDirection;
                $this->moovingTime--;
              }else{
                $this->directionToMove = -1;
              }
            }else{
              $this->motionZ = 0;
              $this->motionX = 0;
              $this->directionToMove = -1;
            }
          }
        }

        return parent::onUpdate($currentTick);
    }

    public function getDirectionFromEntity(Entity $entity): int{//TODO
      //$motion = (new Vector3($this->x - $entity->x, $this->y - $entity->y, $this->z - $entity->z))->normalize();
  		//$this->motionX = $motion->x * $base;
  		//$this->motionZ = $motion->z * $base;

      /*$this->moveVector[Entity::NORTH] = new Vector3(-1, 0, 0);
      $this->moveVector[Entity::SOUTH] = new Vector3(1, 0, 0);
      $this->moveVector[Entity::EAST] = new Vector3(0, 0, -1);
      $this->moveVector[Entity::WEST] = new Vector3(0, 0, 1);*/
    }

    public function doKnockback(){
      foreach($this->getLevel()->getCollidingEntities($this->getBoundingBox()->expandedCopy(0.15, 0.15, 0.15), $this) as $entity){
  			if($entity instanceof Living or $entity instanceof Human or $entity instanceof Vehicle){
          if(($rail = $this->getCurrentRail()) !== null){
            $nextDirection = $this->getDirectionToMove($rail->getDamage(), $entity->getDirection());
            $this->directionToMove = $nextDirection;
            $this->moovingTime = 20;
          }else{
            $this->collisionKnockback($entity, 0.1);
    				$this->move($this->motionX, 0, $this->motionZ);
          }
  			}
  		}
    }

    public function doGravity(){
      $friction = 1 - $this->drag;
  		if($this->onGround and (abs($this->motionX) > 0.00001 or abs($this->motionZ) > 0.00001)){
  			$friction = $this->getLevel()->getBlock($this->temporalVector->setComponents((int) floor($this->x), (int) floor($this->y - 1), (int) floor($this->z) - 1))->getFrictionFactor() * $friction;
  		}

  		$this->motionX *= $friction;
  		$this->motionZ *= $friction;

      if(!$this->level->getBlock(new Vector3($this->x, $this->y - 0.35, $this->z))->getBoundingBox() === null){
  			$this->motionY = 0.1;
  		}elseif($this->level->getBlock(new Vector3($this->x, $this->y - 0.45, $this->z))->getBoundingBox() != null){
  			$this->motionY = 0;
  		}else{
  			$this->motionY -= 0.05;
  		}

      $this->move($this->motionX, $this->motionY, $this->motionZ);
  	}

    public function checkifOffRail(){
      $block = $this->getLevel()->getBlock(new Vector3($this->x + $this->motionX, $this->y, $this->z + $this->motionZ));
      if(!$this->isRail($block)){
        $down = $this->temporalVector->setComponents($this->x + $this->motionX, $this->y - 1, $this->z + $this->motionZ);
        $block = $this->getLevel()->getBlock($down);
        if(!$this->isRail($block)){
          $this->motionX = 0;
        }
      }

      $block = $this->getLevel()->getBlock(new Vector3($this->x, $this->y, $this->z + $this->motionZ));
      if(!$this->isRail($block)){
        $down = $this->temporalVector->setComponents($this->x, $this->y - 1, $this->z + $this->motionZ);
        $block = $this->getLevel()->getBlock($down);
        if(!$this->isRail($block)){
          $this->motionZ = 0;
        }
      }
    }


    /**
     * Check if minecart is currently on a rail and if so center the cart.
     */
    private function checkIfOnRail(){
        for ($y = -1; $y !== 2 and $this->state === Minecart::STATE_INITIAL; $y++) {
            $positionToCheck = $this->temporalVector->setComponents($this->x, $this->y + $y, $this->z);
            $block = $this->level->getBlock($positionToCheck);
            if ($this->isRail($block)) {
                $minecartPosition = $positionToCheck->floor()->add(0.5, 0, 0.5);
                $this->setPosition($minecartPosition);    // Move minecart to center of rail
                $this->state = Minecart::STATE_ON_RAIL;
            }
        }
        if ($this->state !== Minecart::STATE_ON_RAIL) {
            $this->state = Minecart::STATE_OFF_RAIL;
        }
    }

    /**
     * @param Block $rail
     *
     * @return bool
     */
    private function isRail(Block $rail){
        return ($rail !== null and in_array($rail->getId(), [Block::RAIL, Block::ACTIVATOR_RAIL, Block::DETECTOR_RAIL, Block::POWERED_RAIL]));
    }

    /**
     * @return null|Block
     */
    private function getCurrentRail(){
        $block = $this->getLevel()->getBlock($this);
        if ($this->isRail($block)) {
            return $block;
        }
        // Rail could be one block below descending down
        $down = $this->temporalVector->setComponents($this->x, $this->y - 1, $this->z);
        $block = $this->getLevel()->getBlock($down);
        if ($this->isRail($block)) {
            return $block;
        }
        return null;
    }

    /**
     * Attempt to move forward on rail given the direction the cart is already moving, or if not moving based
     * on the direction the player is looking.
     *
     * @param Player $player Player riding the minecart.
     *
     * @return boolean True if minecart moved, false otherwise.
     */
    private function forwardOnRail(int $direction){
        if ($this->direction === -1) {
            $candidateDirection = $direction;
        } else {
            $candidateDirection = $this->direction;
        }
        $rail = $this->getCurrentRail();
        if ($rail !== null) {
            $railType = $rail->getDamage();
            $nextDirection = $this->getDirectionToMove($railType, $candidateDirection);
            if ($nextDirection !== -1) {
                $this->direction = $nextDirection;
                $moved = $this->checkForVertical($railType, $nextDirection);
                if (!$moved) {
                    return $this->moveIfRail();
                } else {
                    return true;
                }
            } else {
                $this->direction = -1;  // Was not able to determine direction to move, so wait for player to look in valid direction
            }
        } else {
            // Not able to find rail
            $this->state = Minecart::STATE_INITIAL;
        }

        return false;
    }

    /**
     * Determine the direction the minecart should move based on the candidate direction (current direction
     * minecart is moving, or the direction the player is looking) and the type of rail that the minecart is on.
     *
     * @param int $railType Type of rail the minecart is on.
     * @param int $candidateDirection Direction minecart already moving, or direction player looking.
     *
     * @return int The direction the minecart should move.
     */
    private function getDirectionToMove($railType, $candidateDirection){
        switch ($railType) {
            case Rail::STRAIGHT_NORTH_SOUTH:
            case Rail::SLOPED_ASCENDING_NORTH:
            case Rail::SLOPED_ASCENDING_SOUTH:
                switch ($candidateDirection) {
                    case Entity::NORTH:
                    case Entity::SOUTH:
                        return $candidateDirection;
                }
                break;
            case Rail::STRAIGHT_EAST_WEST:
            case Rail::SLOPED_ASCENDING_EAST:
            case Rail::SLOPED_ASCENDING_WEST:
                switch ($candidateDirection) {
                    case Entity::WEST:
                    case Entity::EAST:
                        return $candidateDirection;
                }
                break;
            case Rail::CURVED_SOUTH_EAST:
                switch ($candidateDirection) {
                    case Entity::SOUTH:
                    case Entity::EAST:
                        return $candidateDirection;
                    case Entity::NORTH:
                        return $this->checkForTurn($candidateDirection, Entity::EAST);
                    case Entity::WEST:
                        return $this->checkForTurn($candidateDirection, Entity::SOUTH);
                }
                break;
            case Rail::CURVED_SOUTH_WEST:
                switch ($candidateDirection) {
                    case Entity::SOUTH:
                    case Entity::WEST:
                        return $candidateDirection;
                    case Entity::NORTH:
                        return $this->checkForTurn($candidateDirection, Entity::WEST);
                    case Entity::EAST:
                        return $this->checkForTurn($candidateDirection, Entity::SOUTH);
                }
                break;
            case Rail::CURVED_NORTH_WEST:
                switch ($candidateDirection) {
                    case Entity::NORTH:
                    case Entity::WEST:
                        return $candidateDirection;
                    case Entity::SOUTH:
                        return $this->checkForTurn($candidateDirection, Entity::WEST);
                    case Entity::EAST:
                        return $this->checkForTurn($candidateDirection, Entity::NORTH);

                }
                break;
            case Rail::CURVED_NORTH_EAST:
                switch ($candidateDirection) {
                    case Entity::NORTH:
                    case Entity::EAST:
                        return $candidateDirection;
                    case Entity::SOUTH:
                        return $this->checkForTurn($candidateDirection, Entity::EAST);
                    case Entity::WEST:
                        return $this->checkForTurn($candidateDirection, Entity::NORTH);
                }
                break;
        }
        return -1;
    }

    /**
     * Need to alter direction on curves halfway through the turn and reset the minecart to be in the middle of
     * the rail again so as not to collide with nearby blocks.
     *
     * @param int $currentDirection Direction minecart currently moving
     * @param int $newDirection Direction minecart should turn once has hit the halfway point.
     *
     * @return int Either the current direction or the new direction depending on haw far across the rail the minecart is.
     */
    private function checkForTurn($currentDirection, $newDirection){
        switch ($currentDirection) {
            case Entity::NORTH:
                $diff = $this->x - $this->getFloorX();
                if ($diff !== 0 and $diff <= .5) {
                    $dx = ($this->getFloorX() + .5) - $this->x;
                    $this->move($dx, 0, 0);
                    return $newDirection;
                }
                break;
            case Entity::SOUTH:
                $diff = $this->x - $this->getFloorX();
                if ($diff !== 0 and $diff >= .5) {
                    $dx = ($this->getFloorX() + .5) - $this->x;
                    $this->move($dx, 0, 0);
                    return $newDirection;
                }
                break;
            case Entity::EAST:
                $diff = $this->z - $this->getFloorZ();
                if ($diff !== 0 and $diff <= .5) {
                    $dz = ($this->getFloorZ() + .5) - $this->z;
                    $this->move(0, 0, $dz);
                    return $newDirection;
                }
                break;
            case Entity::WEST:
                $diff = $this->z - $this->getFloorZ();
                if ($diff !== 0 and $diff >= .5) {
                    $dz = $dz = ($this->getFloorZ() + .5) - $this->z;
                    $this->move(0, 0, $dz);
                    return $newDirection;
                }
                break;
        }

        return $currentDirection;
    }

    /**
     * @param $railType
     * @param $currentDirection
     *
     * @return bool
     */
    private function checkForVertical($railType, $currentDirection){
        switch ($railType) {
            case Rail::SLOPED_ASCENDING_NORTH:
                switch ($currentDirection) {
                    case Entity::NORTH:
                        // Headed north up
                        $diff = $this->x - $this->getFloorX();
                        if ($diff !== 0 and $diff <= .5) {
                            $dx = ($this->getFloorX() - .1) - $this->x;
                            $this->move($dx, 1, 0);
                            return true;
                        }
                        break;
                    case Entity::SOUTH:
                        // Headed south down
                        $diff = $this->x - $this->getFloorX();
                        if ($diff !== 0 and $diff >= .5) {
                            $dx = ($this->getFloorX() + 1) - $this->x;
                            $this->move($dx, -1, 0);
                            return true;
                        }
                        break;
                }
                break;
            case Rail::SLOPED_ASCENDING_SOUTH:
                switch ($currentDirection) {
                    case Entity::SOUTH:
                        // Headed south up
                        $diff = $this->x - $this->getFloorX();
                        if ($diff !== 0 and $diff >= .5) {
                            $dx = ($this->getFloorX() + 1) - $this->x;
                            $this->move($dx, 1, 0);
                            return true;
                        }
                        break;
                    case Entity::NORTH:
                        // Headed north down
                        $diff = $this->x - $this->getFloorX();
                        if ($diff !== 0 and $diff <= .5) {
                            $dx = ($this->getFloorX() - .1) - $this->x;
                            $this->move($dx, -1, 0);
                            return true;
                        }
                        break;
                }
                break;
            case Rail::SLOPED_ASCENDING_EAST:
                switch ($currentDirection) {
                    case Entity::EAST:
                        // Headed east up
                        $diff = $this->z - $this->getFloorZ();
                        if ($diff !== 0 and $diff <= .5) {
                            $dz = ($this->getFloorZ() - .1) - $this->z;
                            $this->move(0, 1, $dz);
                            return true;
                        }
                        break;
                    case Entity::WEST:
                        // Headed west down
                        $diff = $this->z - $this->getFloorZ();
                        if ($diff !== 0 and $diff >= .5) {
                            $dz = ($this->getFloorZ() + 1) - $this->z;
                            $this->move(0, -1, $dz);
                            return true;
                        }
                        break;
                }
                break;
            case Rail::SLOPED_ASCENDING_WEST:
                switch ($currentDirection) {
                    case Entity::WEST:
                        // Headed west up
                        $diff = $this->z - $this->getFloorZ();
                        if ($diff !== 0 and $diff >= .5) {
                            $dz = ($this->getFloorZ() + 1) - $this->z;
                            $this->move(0, 1, $dz);
                            return true;
                        }
                        break;
                    case Entity::EAST:
                        // Headed east down
                        $diff = $this->z - $this->getFloorZ();
                        if ($diff !== 0 and $diff <= .5) {
                            $dz = ($this->getFloorZ() - .1) - $this->z;
                            $this->move(0, -1, $dz);
                            return true;
                        }
                        break;
                }
                break;
        }

        return false;
    }

    /**
     * Move the minecart as long as it will still be moving on to another piece of rail.
     *
     * @return bool True if the minecart moved.
     */
    private function moveIfRail(){
        $nextMoveVector = $this->moveVector[$this->direction];
        $nextMoveVector = $nextMoveVector->multiply($this->moveSpeed);
        $newVector = $this->add($nextMoveVector->x, $nextMoveVector->y, $nextMoveVector->z);
        $possibleRail = $this->getCurrentRail();
        if (in_array($possibleRail->getId(), [Block::RAIL, Block::ACTIVATOR_RAIL, Block::DETECTOR_RAIL, Block::POWERED_RAIL])) {
            $this->moveUsingVector($newVector);
            return true;
        }

        return false;
    }

    /**
     * Invoke the normal move code, but first need to convert the desired position vector into the
     * delta values from the current position.
     *
     * @param Vector3 $desiredPosition
     */
    private function moveUsingVector(Vector3 $desiredPosition){
        $dx = $desiredPosition->x - $this->x;
        $dy = $desiredPosition->y - $this->y;
        $dz = $desiredPosition->z - $this->z;
        $this->move($dx, $dy, $dz);
    }


    /**
     * @return Rail
     */
    public function getNearestRail(){
        $minX = Math::floorFloat($this->boundingBox->minX);
        $minY = Math::floorFloat($this->boundingBox->minY);
        $minZ = Math::floorFloat($this->boundingBox->minZ);
        $maxX = Math::ceilFloat($this->boundingBox->maxX);
        $maxY = Math::ceilFloat($this->boundingBox->maxY);
        $maxZ = Math::ceilFloat($this->boundingBox->maxZ);

        $rails = [];

        for ($z = $minZ; $z <= $maxZ; ++$z) {
            for ($x = $minX; $x <= $maxX; ++$x) {
                for ($y = $minY; $y <= $maxY; ++$y) {
                    $block = $this->level->getBlock($this->temporalVector->setComponents($x, $y, $z));
                    if (in_array($block->getId(), [Block::RAIL, Block::ACTIVATOR_RAIL, Block::DETECTOR_RAIL, Block::POWERED_RAIL])) $rails[] = $block;
                }
            }
        }

        $minDistance = PHP_INT_MAX;
        $nearestRail = null;
        foreach ($rails as $rail) {
            $dis = $this->distance($rail);
            if ($dis < $minDistance) {
                $nearestRail = $rail;
                $minDistance = $dis;
            }
        }

        return $nearestRail;
    }

    /**
     * @param Player $player
     */
    public function spawnTo(Player $player){
        $pk = new AddEntityPacket();
        $pk->eid = $this->getId();
        $pk->type = Minecart::NETWORK_ID;
        $pk->x = $this->x;
        $pk->y = $this->y + $this->getEyeHeight() - 1.2;
        $pk->z = $this->z;
        $pk->speedX = 0;
        $pk->speedY = 0;
        $pk->speedZ = 0;
        $pk->yaw = 0;
        $pk->pitch = 0;
        $pk->metadata = $this->dataProperties;
        $player->dataPacket($pk);

        parent::spawnTo($player);
    }

    public function attack($damage, EntityDamageEvent $source){
        parent::attack($damage, $source);

        if(!$source->isCancelled()){
          $pk = new EntityEventPacket();
          $pk->eid = $this->id;
          $pk->event = EntityEventPacket::HURT_ANIMATION;
          $this->broadcastPacketToViewers($pk);
        }
    }
}
