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
 * @author - MaruselPlay, LoRd
 * @link https://vk.ru/maruselplay
 * @link https://vk.ru/MisterLoRdIk
 * @link https://github.com/MaruselPlay
 * @link https://github.com/MisterLoRd054
 *
 */

declare(strict_types=1);

namespace pocketmine\entity;

use pocketmine\block\Block;
use pocketmine\block\Rail;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\math\Math;
use pocketmine\math\Vector3;
use pocketmine\item\Item;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\Player;

/**
 * Created by LoRd, vanilla logic Minecart on 14/10/2025.
 */
class Minecart extends Vehicle {
	public const int NETWORK_ID = self::MINECART;

	public const int TYPE_NORMAL = 1;
	public const int TYPE_CHEST = 2;
	public const int TYPE_HOPPER = 3;
	public const int TYPE_TNT = 4;
	public const int TYPE_COMMAND_BLOCK = 5;

	public const int STATE_INITIAL = 0;
	public const int STATE_ON_RAIL = 1;
	public const int STATE_OFF_RAIL = 2;

	public float $height = 0.7;
	public float $width = 0.98;

	public float $moveSpeed = 0.4;

	protected int $maxDeadTicks = 0;
	protected float $baseOffset = 0.32;

	private int $state = Minecart::STATE_INITIAL;
	private int $direction = -1;
	private int $directionToMove = -1;
	private int $moovingTime = 0;
	private array $moveVector = [];

	private bool $hasBeenAttacked = false;
  private bool $needsHealthRegen = false;

	public function initEntity(): void{
		$this->setMaxHealth(40);
		$this->setHealth($this->getMaxHealth());
		$this->moveVector[Entity::NORTH] = new Vector3(-1, 0, 0);
		$this->moveVector[Entity::SOUTH] = new Vector3(1, 0, 0);
		$this->moveVector[Entity::EAST] = new Vector3(0, 0, -1);
		$this->moveVector[Entity::WEST] = new Vector3(0, 0, 1);
		parent::initEntity();
	}

	public function getName(): string{
		return "Minecart";
	}

	public function getType(): int{
		return self::TYPE_NORMAL;
	}

	public function performHurtAnimation(): void{
		if(!$this->hasBeenAttacked){
		  $this->setVehicleHealth(24);
		}else{
			$this->setVehicleHealth(max(5, $this->getHealth() - 15));
		}
		parent::performHurtAnimation();
	}

	public function canRide(): bool{
		return $this->isAlive() and $this->linkedEntity === null and $this->getType() === self::TYPE_NORMAL;
	}

	public function attack(EntityDamageEvent $source): bool{
		if(!$source->isCancelled()){
			$hurtTime = $this->getRollingAmplitude();
			$this->performHurtAnimation();
			if($source instanceof EntityDamageByEntityEvent) {
				$damager = $source->getDamager();
	
				$this->getLevel()->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_ATTACK_NODAMAGE, 319);

				$flag = ($damager instanceof Player and $damager->isCreative());
				if($flag or $this->getHealth() <= 0 or ($hurtTime > 0 and $hurtTime < 9)){
					if(!$flag){
						foreach($this->getDrops() as $item){
							$this->getLevel()->dropItem($this, $item);
						}
					}
					$this->close();
				}else{
					if($this->hasBeenAttacked) {
						$this->setMaxHealth(20);
						$this->needsHealthRegen = true;
					}
			  }
			}
		}
		return true;
	}

	public function shouldUpdateNextTick(int $currentTick): bool{
		if($this->needsHealthRegen){
			return true;
		}
		return parent::shouldUpdateNextTick($currentTick);
	}

	public function entityBaseTick(int $tickDiff = 1): bool{
		$hasUpdate = parent::entityBaseTick($tickDiff);
		if(!$this->isClosed()){
			if($this->getRollingAmplitude() > 0){
				if($this->getRollingAmplitude() - 1 === 0 and !$this->needsHealthRegen){
				  $this->hasBeenAttacked = true;
				}
			}
			if($this->needsHealthRegen and $this->getHealth() < $this->getMaxHealth()){
				$newHealth = min($this->getMaxHealth(), $this->getHealth() + 1);
				$this->setVehicleHealth($newHealth);
				if($newHealth >= $this->getMaxHealth()){
					$this->needsHealthRegen = false;
				}
				$hasUpdate = true;
			}
		}

		return $hasUpdate;
  }

	public function onUpdate(int $currentTick): bool{
			if($this->closed) {
				return false;
			}

			//if(($amplitude = $this->getRollingAmplitude()) > 0){
				//$this->setRollingAmplitude($amplitude - 1);
			//}

			if($this->isAlive()){
				if(($player = $this->getLinkedEntity()) instanceof Entity){
					if($this->state === Minecart::STATE_INITIAL){
						$this->checkIfOnRail();
					}elseif($this->state === Minecart::STATE_ON_RAIL){
						$hasUpdate = $this->forwardOnRail($player->getDirection());
					}
				}else{
					//$this->doGravity();
					$this->doKnockback();
				}

				if($this->directionToMove !== -1){
					if($this->moovingTime > 0){
						if(($rail = $this->getCurrentRail()) !== null){
							$nextDirection = $this->getDirectionToMove($rail->getDamage(), $this->directionToMove);
							if($nextDirection !== -1){
								$this->checkForVertical($rail->getDamage(), $nextDirection);
								$direction = $this->moveVector[$nextDirection];
								$speed = $this->moveSpeed * ($this->moovingTime / 20);
								//$this->motionX += $direction->x * $speed;
								//$this->motionZ += $direction->z * $speed;
								$this->move($direction->x * $speed, 0, $direction->z * $speed);
								$this->updateMovement();
								$this->directionToMove = $nextDirection;
								$this->moovingTime--;
							}
						}else{
							$this->directionToMove = -1;
						}
					}else{
						$this->directionToMove = -1;
					}
				}
			}

			return parent::onUpdate($currentTick);
	}

	public function getDirectionToEntity(Entity $entity): int{
		$diff = $this->subtract($entity);
		if(abs($diff->x) > abs($diff->z)){
			if($diff->x < 0){
				return Entity::NORTH;
			}else{
				return Entity::SOUTH;
			}
		}else{
			if($diff->z < 0){
				return Entity::EAST;
			}else{
				return Entity::WEST;
			}
		}
	}

	public function doKnockback(){
		foreach($this->getLevel()->getCollidingEntities($this->getBoundingBox()->expandedCopy(0.12, 0.12, 0.12), $this) as $entity){
			if($entity instanceof Living or $entity instanceof Human or $entity instanceof Vehicle){
				if(($rail = $this->getCurrentRail()) !== null){
					$nextDirection = $this->getDirectionToMove($rail->getDamage(), $this->getDirectionToEntity($entity));
					$this->directionToMove = $nextDirection;
					$this->moovingTime = 20;
				}else{
					/*$this->getLevel()->getServer()->addAsyncCollision([
						"eid" => $this->getId(),
						"levelId" => $this->getLevel()->getId(),
						"bb" => $this->boundingBox,
						"power" => 0.13,
					]);*/
					$this->yaw = $entity->yaw + 90;
					$this->collisionKnockback($entity, 0.13);
				}
			}
		}
	}

	/*protected function tryChangeMovement(): void{
		$friction = 1 - $this->drag;
		if($this->onGround and (abs($this->motionX) > 0.00001 or abs($this->motionZ) > 0.00001)){
			$friction = $this->getLevel()->getBlock($this->temporalVector->setComponents((int) floor($this->x), (int) floor($this->y - 1), (int) floor($this->z) - 1))->getFrictionFactor() * $friction;
		}

		$this->motionX *= $friction;
		$this->motionZ *= $friction;




		$friction = 1 - $this->drag;

		if($this->getCurrentRail() === null){
			if($this->level->getBlock(new Vector3($this->x, $this->y - 0.45, $this->z))->getBoundingBox() !== null){
				$this->motionY = 0;
			}else{
				$this->motionY -= $this->gravity;
			}

			if($this->level->getBlock(new Vector3($this->x, $this->y - 0.35, $this->z))->getBoundingBox() !== null){
				$this->motionY = 0.1;
			}
			$friction *= $this->level->getBlock($this->floor()->subtract(0, 1, 0))->getFrictionFactor();
		}

		$this->motionY *= $friction;
		$this->motionX *= $friction;
		$this->motionZ *= $friction;
	}*/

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
							$this->setPosition($minecartPosition);		// Move minecart to center of rail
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
	private function forwardOnRail(int $direction, bool $byForce = false){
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
									return $this->moveIfRail($byForce);
							} else {
									return true;
							}
					} else {
							$this->direction = -1;	// Was not able to determine direction to move, so wait for player to look in valid direction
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
	private function moveIfRail(bool $byForce = false){
			$nextMoveVector = $this->moveVector[$this->direction];
			$nextMoveVector = $nextMoveVector->multiply($byForce ? $this->moveSpeed * ($this->moovingTime / 20) : $this->moveSpeed);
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

	public function getDrops(): array{
		return [
			Item::get(Item::MINECART, 0, 1)
		];
	}

	public function spawnTo(Player $player): void{
		$pk = new AddEntityPacket();
		$pk->eid = $this->getId();
		$pk->type = self::NETWORK_ID;
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->speedX = 0;
		$pk->speedY = 0;
		$pk->speedZ = 0;
		$pk->yaw = 0;
		$pk->pitch = 0;
		$pk->metadata = $this->dataProperties;
		$player->dataPacket($pk);

		Entity::spawnTo($player);
	}
}
