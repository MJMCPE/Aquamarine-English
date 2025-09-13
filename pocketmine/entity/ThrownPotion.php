<?php

/*
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * Author - MaruselPlay
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\entity;

use pocketmine\item\SplashPotion;
use pocketmine\level\Level;
use pocketmine\level\particle\SpellParticle;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ShortTag;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\Player;

class ThrownPotion extends Projectile {
	public const int NETWORK_ID = self::SPLASH_POTION;

	const DATA_POTION_ID = 37;

	public float $width = 0.25;
	public float $length = 0.25;
	public float $height = 0.25;

	protected float $gravity = 0.1;
	protected float $drag = 0.05;

	private bool $hasSplashed = false;

	protected function initEntity(): void
	{
		parent::initEntity();

		if(!isset($this->namedtag->PotionId)){
			$this->namedtag->PotionId = new ShortTag("PotionId", SplashPotion::AWKWARD);
		}

		unset($this->dataProperties[self::DATA_SHOOTER_ID]);
		$this->setDataProperty(self::DATA_POTION_ID, self::DATA_TYPE_SHORT, $this->getPotionId());
	}

	public function getPotionId(): int
	{
		return (int) $this->namedtag["PotionId"];
	}

	public function splash(): void
	{
		if(!$this->hasSplashed){
			$this->hasSplashed = true;
			$color = SplashPotion::getColor($this->getPotionId());
			$this->getLevel()->addParticle(new SpellParticle($this, $color[0], $color[1], $color[2]));
			$radius = 4;
			foreach ($this->getLevel()->getNearbyEntities($this->getBoundingBox()->grow($radius, $radius, $radius)) as $p) {
				foreach(SplashPotion::getEffectsById($this->getPotionId()) as $effect){
					$p->addEffect($effect);
				}
			}

			$this->close();
		}
	}

	public function fall(float $fallDistance): void{

	}

	/**
	 * @param $currentTick
	 *
	 * @return bool
	 */
	public function onUpdate(int $currentTick): bool
	{
		$hasUpdate = parent::onUpdate($currentTick);
		if($this->closed){
			return false;
		}

		if($this->isCollided){
			$this->splash();
			return false;
		}

		if($this->age > 1200 or $this->age < 0){
			$this->close();
			return false;
		}

		return $hasUpdate;
	}

	/**
	 * @param Player $player
	 */
	public function spawnTo(Player $player): void
	{
		$pk = new AddEntityPacket();
		$pk->type = ThrownPotion::NETWORK_ID;
		$pk->eid = $this->getId();
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->speedX = $this->motionX;
		$pk->speedY = $this->motionY;
		$pk->speedZ = $this->motionZ;
		$pk->metadata = $this->dataProperties;
		$player->dataPacket($pk);

		parent::spawnTo($player);
	}
}
