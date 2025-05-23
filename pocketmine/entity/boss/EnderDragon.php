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

use pocketmine\entity\Attribute;
use pocketmine\entity\Entity;
use pocketmine\entity\Monster;
use pocketmine\math\Vector3;
use pocketmine\Server;

class EnderDragon extends Monster {

	public const NETWORK_ID = self::ENDER_DRAGON;

	public float $width = 13;
	public float $height = 4;

	public float $gravity = 0;
	public float $drag = 0;

	private array $movements = [];
	private int $currentMovementPosition = 0;

	private int $waitAtPortalTime = 20 * 20;
	private bool $waitingAtPortal = false;

	public function initEntity(){
		$this->setMaxHealth(200);
		parent::initEntity();

		$this->movements = json_decode(file_get_contents(Server::getInstance()->getResourcePath() . "dragon_movements.json"), true);
	}

	public function onUpdate(int $currentTick): bool{
		if($this->waitingAtPortal){
			$this->waitAtPortalTime--;
			if($this->waitAtPortalTime <= 0){
				$this->waitingAtPortal = false;
				$this->waitAtPortalTime = 20 * 20;
			}
			$this->scheduleUpdate();
			return parent::onUpdate($currentTick);
		}

		if($this->currentMovementPosition >= count($this->movements)){
			$this->currentMovementPosition = 0;
		}

		$movement = $this->movements[$this->currentMovementPosition];

		$nextPos = new Vector3($movement[0], $movement[1], $movement[2]);
		$this->setPosition($nextPos);
		$this->setRotation($movement[3], $movement[4], $movement[5]);

		if(sqrt(($nextPos->x ** 2) + ($nextPos->z ** 2)) < 0.3){
			$this->waitingAtPortal = true;
		}

		if($currentTick % 20 === 0){
			if($this->getHealth() < $this->getMaxHealth()){
				$this->setHealth($this->getHealth() + 1);
			}

			if(mt_rand(1, 5) === 1){
				$this->tryShoot();
			}
		}

		$this->updateMovement();

		$this->currentMovementPosition++;

		return parent::onUpdate($currentTick);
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
