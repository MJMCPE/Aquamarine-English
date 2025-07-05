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
 * @link https://github.com/MaruselPlay/Aquamarine-Private
 * VK - https://vk.com/maruselplay
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\entity\boss;

use pocketmine\block\Block;
use pocketmine\block\BlockIds;
use pocketmine\entity\Attribute;
use pocketmine\entity\EnderCrystal;
use pocketmine\entity\Entity;
use pocketmine\entity\Monster;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\Player;
use pocketmine\scheduler\AsyncClosureTask;
use pocketmine\Server;

class EnderDragon extends Monster {

	public const int NETWORK_ID = self::ENDER_DRAGON;
	
	private const string DRAGON_MOVEMENTS_FILE = "dragon_movements.json";
	private const int WAIT_AT_PORTAL_TIME = 20 * 20;

	public float $width = 13;
	public float $height = 4;

	public float $gravity = 0;
	public float $drag = 0;

	protected int $maxDeadTicks = 20 * 10;

	private int $currentMovementPosition = 0;
	private int $waitingAtPortalTime = self::WAIT_AT_PORTAL_TIME;
	private bool $isWaitingAtPortal = false;
	private bool $isFlyingToPortal = false;
	private bool $attackedPlayer = false;

	public function __construct(Level $level, CompoundTag $nbt, private ?array $movements = null, private ?Vector3 $center = null){
		parent::__construct($level, $nbt);

		if(isset($nbt->Movements)){
			$this->movements = (array) $nbt->Movements->getValue();
		}

		if(isset($nbt->Center)){
			$this->center = new Vector3((int) $nbt->Center[0], (int) $nbt->Center[1], (int) $nbt->Center[2]);
		}
	}

	public function initEntity(): void{
		$this->setMaxHealth(400);
		parent::initEntity();
		if(isset($this->namedtag->WaitingAtPortalTime)){
			$this->waitingAtPortalTime = (int) $this->namedtag["WaitingAtPortalTime"];
		}
		if(isset($this->namedtag->IsWaitingAtPortal)){
			$this->isWaitingAtPortal = (bool) $this->namedtag["IsWaitingAtPortal"];
		}
		if(isset($this->namedtag->CurrentMovementPosition)){
			$this->currentMovementPosition = (int) $this->namedtag["CurrentMovementPosition"];
		}
		if(isset($this->namedtag->isFlyingToPortal)){
			$this->isFlyingToPortal = (bool) $this->namedtag["isFlyingToPortal"];
		}

		if($this->movements === null and $this->center === null and $this->getLevel()->getDimension() === Level::DIMENSION_END){
			$this->center = new Vector3(0, 80, 0);
			for($y = 150; $y > 20; $y--){
				if($this->getLevel()->getBlockIdAt(0, $y, 0) === BlockIds::BEDROCK){
					$this->center = new Vector3(0, $y + 1, 0);
					break;
				}
			}

			$center = igbinary_serialize($this->center);
			$file = Server::getInstance()->getResourcePath() . self::DRAGON_MOVEMENTS_FILE;
			$dragonEntity = $this;
			//the following code is required to adjust the Y coordinate of the movements based on the center position
			Server::getInstance()->getScheduler()->scheduleAsyncTask(new AsyncClosureTask(function() use ($file, $center): void{
				/**
				 * @var AsyncClosureTask $this
				 */
				ini_set("memory_limit", '-1');
				$center = igbinary_unserialize($center);
				$movements = json_decode(file_get_contents($file), true);
				$gettingCloser = false;
				$currentPos = new Vector3(0, 0, 0);
				foreach($movements as $movement){
					$nextPos = new Vector3($movement[0], $movement[1], $movement[2]);

					if(sqrt(($nextPos->x ** 2) + ($nextPos->z ** 2)) < 1){
						if(sqrt(($nextPos->x ** 2) + ($nextPos->z ** 2)) < sqrt(($currentPos->x ** 2) + ($currentPos->z ** 2))){
							$gettingCloser = true;
						}else{
							if($gettingCloser){
								$gettingCloser = false;
								$diffY = $center->y - $nextPos->y;
								break;
							}
						}
					}
					$currentPos = $nextPos;
				}

				foreach($movements as $key => $movement){
					$movements[$key] = [
						$movement[0],
						$movement[1] + $diffY,
						$movement[2],
						$movement[3],
						$movement[4],
						$movement[5]
					];
				}
				$this->setResult($movements);
				unset($movements);
			}, function() use ($dragonEntity): void{
				/**
				 * @var AsyncClosureTask $this
				 */
				$dragonEntity->setMovements($this->getResult());
				$dragonEntity->scheduleUpdate();
				$this->setResult(null);
			}));
		}
		$this->addBossBar();
	}

	public function saveNBT(): void{
		parent::saveNBT();

		if($this->movements !== null){
			$this->namedtag->Movements = new ListTag("Movements", $this->movements);
		}

		if($this->center !== null){
			$this->namedtag->Center = new ListTag("Center", [
				new IntTag("", (int) $this->center->x),
				new IntTag("", (int) $this->center->y),
				new IntTag("", (int) $this->center->z)
			]);
		}

		$this->namedtag->WaitingAtPortalTime = new IntTag("WaitingAtPortalTime", $this->waitingAtPortalTime);
		$this->namedtag->IsWaitingAtPortal = new ByteTag("IsWaitingAtPortal", $this->isWaitingAtPortal ? 1 : 0);
		$this->namedtag->CurrentMovementPosition = new IntTag("CurrentMovementPosition", $this->currentMovementPosition);
		$this->namedtag->isFlyingToPortal = new ByteTag("isFlyingToPortal", $this->isFlyingToPortal ? 1 : 0);
	}

	public function setMovements(array $movements): void{
		$this->movements = $movements;
	}

	public function setMotion(Vector3 $motion, bool $update = true): bool{
		return false;
	}

	public function getDirectionVector(): Vector3{
		$y = -sin(deg2rad($this->pitch + 40));
		$xz = cos(deg2rad($this->pitch + 40));
		$x = -$xz * sin(deg2rad($this->yaw));
		$z = $xz * cos(deg2rad($this->yaw));

		return $this->temporalVector->setComponents(-$x, $y, -$z)->normalize();
	}

	public function attack(EntityDamageEvent $source): bool{
		if($source->getCause() === EntityDamageEvent::CAUSE_SUFFOCATION){
			return false;
		}
		if($source instanceof EntityDamageByEntityEvent){
			$source->setKnockBack(0);
		}

		if($this->attackedPlayer or !$this->isWaitingAtPortal or !$source instanceof EntityDamageByEntityEvent or !$source->getDamager() instanceof Player){
			return parent::attack($source);;
		}

		if(mt_rand(1, 10) === 1){
			$this->attackedPlayer = true;
			$blocks = $this->getLineOfSight(15, 1, [BlockIds::AIR]);
			$pos = array_pop($blocks);
			$cloud = Entity::createEntity("EnderDragonPotionCloud", $this->level, Entity::createBaseNBT($pos->add(0, 1, 0), new Vector3(0, 0 ,0), 0, 0));
			$cloud->spawnToAll();
		}

		return parent::attack($source);
	}

	public function onUpdate(int $currentTick): bool{
		if($this->movements === null or count($this->movements) === 0 or !$this->isAlive()){
			return Entity::onUpdate($currentTick);
		}

		if($this->isWaitingAtPortal){
			$this->waitingAtPortalTime--;
			if($this->waitingAtPortalTime <= 0){
				$this->isWaitingAtPortal = false;
				$this->waitingAtPortalTime = self::WAIT_AT_PORTAL_TIME;
			}
			$this->scheduleUpdate();
			return Entity::onUpdate($currentTick);
		}

		if($this->currentMovementPosition >= count($this->movements)){
			$this->currentMovementPosition = 0;
		}

		$movement = $this->movements[$this->currentMovementPosition];

		$nextPos = new Vector3($movement[0], $movement[1], $movement[2]);

		if($nextPos->distance($this->center) < 2){
			if($nextPos->distance($this->center) < $this->distance($this->center)){
				$this->isFlyingToPortal = true;
			}else{
				if($this->isFlyingToPortal){
					$this->isFlyingToPortal = false;
					$this->isWaitingAtPortal = true;
					$this->attackedPlayer = false;
					$this->motionX = 0;
					$this->motionY = 0;
					$this->motionZ = 0;
					$this->setPosition($this->center);
					$this->updateMovement();
					return Entity::onUpdate($currentTick);
				}
			}
		}

		if($currentTick % 20 === 0){
			if($this->getHealth() > 0 and $this->getHealth() < $this->getMaxHealth()){
				$canRegenerate = false;
				foreach($this->level->getEntities() as $entity){
					if($entity instanceof EnderCrystal){
						$canRegenerate = true;
						break;
					}
				}
				if($canRegenerate){
					$this->setHealth($this->getHealth() + 2);
				}
			}

			if(mt_rand(1, 5) === 1){
				$this->tryShoot();
			}
		}

		$this->setPosition($nextPos);
		$this->setRotation($movement[3], $movement[4], $movement[5]);
		$this->updateMovement();

		$this->currentMovementPosition++;

		return Entity::onUpdate($currentTick);
	}

	protected function onDeathUpdate(int $tickDiff): bool{
		if($this->deadTicks >= $this->maxDeadTicks){ //по идеи вызывается только один раз. Исправить если это не так
			$this->level->setBlock($this->center, Block::get(BlockIds::DRAGON_EGG));
			$this->fillPortal();
			$this->placeEndGateway();
		}
		return parent::onDeathUpdate($tickDiff);
	}

	public function fillPortal(): void{
		$this->level->setBlock($this->center->add(0, -4, 1), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(0, -4, -1), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(0, -4, 2), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(0, -4, -2), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(1, -4, 1), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(1, -4, -1), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(1, -4, 2), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(1, -4, -2), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(1, -4, 0), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(2, -4, 1), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(2, -4, 0), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(2, -4, -1), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(-1, -4, 0), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(-1, -4, -1), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(-1, -4, -2), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(-1, -4, 1), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(-1, -4, 2), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(-2, -4, 1), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(-2, -4, 0), Block::get(BlockIds::END_PORTAL));
		$this->level->setBlock($this->center->add(-2, -4, -1), Block::get(BlockIds::END_PORTAL));
	}

	public function placeEndGateway(): void{
		$angle = deg2rad(mt_rand(0, 360));
		$radius = 85;
		$pos = new Vector3($radius * cos($angle), $this->y, $radius * sin($angle));
		$tempPos = new Vector3(0, 72, 0);
		for($yOffset = -2; $yOffset <= 2; $yOffset++){
			for($xOffset = -1; $xOffset <= 1; $xOffset++){
				for($zOffset = -1; $zOffset <= 1; $zOffset++){
					$tempPos->x = $pos->x + $xOffset;
					$tempPos->y = $pos->y + $yOffset;
					$tempPos->z = $pos->z + $zOffset;
					$xCenter = $tempPos->x === $pos->x;
					$yCenter = $tempPos->y === $pos->y;
					$zCenter = $tempPos->z === $pos->z;
					$center = abs($yOffset) === 2;

					if($xCenter and $yCenter and $zCenter){
						$this->level->setBlock($tempPos, Block::get(BlockIds::END_GATEWAY));
					}elseif($yCenter){
						$this->level->setBlock($tempPos, Block::get(BlockIds::AIR));
					}elseif($center and $xCenter and $zCenter){
						$this->level->setBlock($tempPos, Block::get(BlockIds::BEDROCK));
					}elseif(($xCenter or $zCenter) and !$center){
						$this->level->setBlock($tempPos, Block::get(BlockIds::BEDROCK));
					}else{
						$this->level->setBlock($tempPos, Block::get(BlockIds::AIR));
					}
				}
			}
		}
	}

	public function tryShoot(): void{
		$viewers = array_filter($this->getViewers(), function($viewer): bool{
			return $viewer->isSurvival() and $viewer->isAlive() and $viewer->distance($this) < 200;
		});

		if(count($viewers) === 0){
			return;
		}

		$target = $viewers[array_rand($viewers)];

		$direction = $target->subtract($this);
    $normalizedDirection = $direction->normalize();
    $motion = $normalizedDirection->multiply(2);

		$fireball = Entity::createEntity("DragonFireBall", $this->level, Entity::createBaseNBT($this, $motion, 0, 0));
		$fireball->spawnToAll();
	}

	public function getName(): string{
		return "Ender Dragon";
	}

	public function getXpDropAmount(): int{
		return 12000;
	}
}
