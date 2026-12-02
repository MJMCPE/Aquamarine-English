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


use pocketmine\block\Block;
use pocketmine\Player;
use pocketmine\event\entity\EntityDamageByChildEntityEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityDeathEvent;
use pocketmine\event\entity\EntityRegainHealthEvent;
use pocketmine\event\Timings;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\Item as ItemItem;
use pocketmine\math\Vector3;
use pocketmine\math\VoxelRayTrace;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\Tag;
use pocketmine\network\mcpe\protocol\EntityEventPacket;

abstract class Living extends Entity implements Damageable{

	/**
	 * The default knockback multiplier when an entity is hit by another entity.
	 * Larger values knock the entity back with increased velocity.
	 */
	public const DEFAULT_KNOCKBACK_FORCE = 0.2;
	/**
	 * Limit of an entity's vertical knockback velocity when hit by another entity. Without this limit, the entity
	 * may be knocked far up into the air with large knockback forces.
	 */
	public const DEFAULT_KNOCKBACK_VERTICAL_LIMIT = 0.4;

	protected bool $invisible = false;
	protected float $jumpVelocity = 0.4;
	protected int $attackTime = 0;

	protected function initEntity(): void{
		parent::initEntity();

		$health = $this->getMaxHealth();

		if(isset($this->namedtag->HealF)){
			$health = $this->namedtag["HealF"];
			unset($this->namedtag["HealF"]);
		}elseif(isset($this->namedtag->Health)){
			$healthTag = $this->namedtag->Health;
			/** @var Tag $healthTag */
			$health = (float) $healthTag->getValue(); //Older versions of PocketMine-MP incorrectly saved this as a short instead of a float
			if(!($healthTag instanceof FloatTag)){
				unset($this->namedtag->Health);
			}
		}

		$this->setHealth($health);
	}

	/**
	 * @param int $amount
	 */
	public function setHealth(float $amount): void{
		$wasAlive = $this->isAlive();
		parent::setHealth((float) $amount);
		if($this->isAlive() and !$wasAlive){
			$pk = new EntityEventPacket();
			$pk->eid = $this->getId();
			$pk->event = EntityEventPacket::RESPAWN;
			$this->server->broadcastPacket($this->hasSpawned, $pk);
		}
	}

	public function saveNBT(){
		parent::saveNBT();
		$this->namedtag->Health = new FloatTag("Health", $this->getHealth());
	}

	/**
	 * @param Entity $entity
	 *
	 * @return bool
	 */
	public function hasLineOfSight(Entity $entity){
		//TODO: head height
		return true;
	}

	public function heal($amount, EntityRegainHealthEvent $source){
		parent::heal($amount, $source);
		if($source->isCancelled()){
			return;
		}

		$this->attackTime = 0;
	}

	/**
	 * Returns the initial upwards velocity of a jumping entity in blocks/tick, including additional velocity due to effects.
	 * @return float
	 */
	public function getJumpVelocity() : float{
		return $this->jumpVelocity + ($this->hasEffect(Effect::JUMP) ? (($this->getEffect(Effect::JUMP)->getEffectLevel()) / 10) : 0);
	}

	/**
	 * Called when the entity jumps from the ground. This method adds upwards velocity to the entity.
	 */
	public function jump() : void{
		$this->motionY = $this->getJumpVelocity(); //Y motion should already be 0 if we're jumping from the ground.
	}

	/**
	 * @param float						 $damage
	 * @param EntityDamageEvent $source
	 *
	 * @return bool|void
	 */
	public function attack(EntityDamageEvent $source): bool{
		if($this->noDamageTicks > 0){
			$source->setCancelled();
		}

		if($this->attackTime > 0){
			$lastCause = $this->getLastDamageCause();
			if($lastCause !== null and $lastCause->getDamage() >= $source->getDamage()){
				$source->setCancelled();
			}
		}

		if(!parent::attack($source) or $source->isCancelled()){
			return false;
		}

		if($source instanceof EntityDamageByChildEntityEvent and $source->getKnockBack() > 0){
			$e = $source->getChild();
			if($e !== null){
				$motion = $e->getMotion();
				$this->knockBack($motion->x, $motion->z, $source->getKnockBack());
			}
		}elseif($source instanceof EntityDamageByEntityEvent and $source->getKnockBack() > 0){
			$e = $source->getDamager();
			if($e !== null){
				$deltaX = $this->x - $e->x;
				$deltaZ = $this->z - $e->z;
				$this->knockBack($deltaX, $deltaZ, $source->getKnockBack());
			}
		}

		$pk = new EntityEventPacket();
		$pk->eid = $this->getId();
		$pk->event = $this->getHealth() <= 0 ? EntityEventPacket::DEATH_ANIMATION : EntityEventPacket::HURT_ANIMATION; //Ouch!
		$this->broadcastPacketToViewers($pk);

		$this->attackTime = 6; //0.5 seconds cooldown

		return true;
	}

	public function knockBack(float $x, float $z, float $force = self::DEFAULT_KNOCKBACK_FORCE, ?float $verticalLimit = self::DEFAULT_KNOCKBACK_VERTICAL_LIMIT): void{
		$f = sqrt($x * $x + $z * $z);
		if($f <= 0){
			return;
		}
		if(mt_rand() / mt_getrandmax() > $this->getAttributeMap()->getAttribute(Attribute::KNOCKBACK_RESISTANCE)->getValue()){
			$f = 1 / $f;

			$motionX = $this->motionX / 2;
			$motionY = $this->motionY / 1.8;
			$motionZ = $this->motionZ / 2;
			$motionX += $x * $f * $force * 0.5;
			$motionY += $force;
			$motionZ += $z * $f * $force * 0.5;

			$verticalLimit ??= $force;
			if($motionY > $verticalLimit){
				$motionY = $verticalLimit;
			}

			$this->setMotion(new Vector3($motionX, $motionY, $motionZ));
		}
	}

	/**
	 * True if this creature should drop cooked meat: it is on fire, died to fire/lava, or was killed
	 * by a player holding a Fire Aspect weapon (the core sets the fire only AFTER the hit that
	 * kills the mob, so isOnFire() alone is false at drop time for one-hit kills).
	 */
	public function diedBurning(): bool{
		if($this->isOnFire()){
			return true;
		}
		$cause = $this->lastDamageCause;
		if($cause instanceof EntityDamageEvent and in_array($cause->getCause(), [EntityDamageEvent::CAUSE_LAVA, EntityDamageEvent::CAUSE_FIRE_TICK, EntityDamageEvent::CAUSE_FIRE], true)){
			return true;
		}
		if($cause instanceof EntityDamageByEntityEvent){
			$damager = $cause->getDamager();
			if($damager instanceof Player and $damager->getInventory()->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_FIRE_ASPECT) > 0){
				return true;
			}
		}
		return false;
	}

	public function hasHeadBlock(): bool{
		return $this->getLevel()->getHighestBlockAt($this->getFloorX(), $this->getFloorZ()) > $this->y;
	}

	protected function addAttributes(): void{
		$this->attributeMap->addAttribute(Attribute::getAttribute(Attribute::HEALTH));
		$this->attributeMap->addAttribute(Attribute::getAttribute(Attribute::FOLLOW_RANGE));
		$this->attributeMap->addAttribute(Attribute::getAttribute(Attribute::KNOCKBACK_RESISTANCE));
		$this->attributeMap->addAttribute(Attribute::getAttribute(Attribute::MOVEMENT_SPEED));
		$this->attributeMap->addAttribute(Attribute::getAttribute(Attribute::ATTACK_DAMAGE));
		$this->attributeMap->addAttribute(Attribute::getAttribute(Attribute::ABSORPTION));
	}

	public function kill(){
		parent::kill();
		$this->callDeathEvent();
	}

	protected function callDeathEvent(){
		$this->server->getPluginManager()->callEvent($ev = new EntityDeathEvent($this, $this->getDrops()));
		foreach($ev->getDrops() as $item){
			if($item->getCount() > 0){
				$this->getLevel()->dropItem($this, $item);
			}
		}
	}

	public function entityBaseTick(int $tickDiff = 1): bool{
		Timings::$timerLivingEntityBaseTick->startTiming();

		$hasUpdate = parent::entityBaseTick($tickDiff);

		$this->doEffectsTick($tickDiff);

		if($this->isAlive()){
			if($this->isInsideOfSolid() and $this->server->getTick() % 10 === 0){
				$hasUpdate = true;
				$ev = new EntityDamageEvent($this, EntityDamageEvent::CAUSE_SUFFOCATION, 1);
				$this->attack($ev);
			}

			if(!$this->canBreathe()){
				$this->setBreathing(false);
				$this->doAirSupplyTick($tickDiff);
			}elseif(!$this->isBreathing()){
				$this->setBreathing(true);
				$this->setAirSupplyTicks(400);
			}
		}

		if($this->attackTime > 0){
			$this->attackTime -= $tickDiff;
		}

		Timings::$timerLivingEntityBaseTick->stopTiming();
		return $hasUpdate;
	}

	protected function doEffectsTick(int $tickDiff = 1){
		foreach($this->effects as $effect){
			if($effect->canTick()){
				$effect->applyEffect($this);
			}
			$effect->setDuration(max(0, $effect->getDuration() - $tickDiff));
			if($effect->getDuration() <= 0){
				$this->removeEffect($effect->getId());
			}
		}
	}

	/**
	 * Ticks the entity's air supply when it cannot breathe.
	 * @param int $tickDiff
	 */
	protected function doAirSupplyTick(int $tickDiff){
		$ticks = $this->getAirSupplyTicks() - $tickDiff;

		if($ticks <= -20){
			$this->setAirSupplyTicks(0);
			$this->onAirExpired();
		}else{
			$this->setAirSupplyTicks($ticks);
		}
	}

	/**
	 * Returns whether the entity can currently breathe.
	 * @return bool
	 */
	public function canBreathe() : bool{
		return $this->hasEffect(Effect::WATER_BREATHING) or !$this->isInsideOfWater();
	}

	/**
	 * Returns whether the entity is currently breathing or not. If this is false, the entity's air supply will be used.
	 * @return bool
	 */
	public function isBreathing() : bool{
		return $this->getDataFlag(self::DATA_FLAGS, self::DATA_FLAG_BREATHING);
	}

	/**
	 * Sets whether the entity is currently breathing. If false, it will cause the entity's air supply to be used.
	 * For players, this also shows the oxygen bar.
	 *
	 * @param bool $value
	 */
	public function setBreathing(bool $value = true){
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_BREATHING, $value);
	}

	/**
	 * Returns the number of ticks remaining in the entity's air supply. Note that the entity may survive longer than
	 * this amount of time without damage due to enchantments such as Respiration.
	 *
	 * @return int
	 */
	public function getAirSupplyTicks() : int{
		return $this->getDataProperty(self::DATA_AIR);
	}

	/**
	 * Sets the number of air ticks left in the entity's air supply.
	 * @param int $ticks
	 */
	public function setAirSupplyTicks(int $ticks){
		$this->setDataProperty(self::DATA_AIR, self::DATA_TYPE_SHORT, $ticks);
	}

	/**
	 * Called when the entity's air supply ticks reaches -20 or lower. The entity will usually take damage at this point
	 * and then the supply is reset to 0, so this method will be called roughly every second.
	 */
	public function onAirExpired(){
		$ev = new EntityDamageEvent($this, EntityDamageEvent::CAUSE_DROWNING, 2);
		$this->attack($ev);
	}

	/**
	 * @return ItemItem[]
	 */
	public function getDrops(): array{
		return [];
	}

	/**
	 * @param int	 $maxDistance
	 * @param int	 $maxLength
	 * @param array $transparent
	 *
	 * @return Block[]
	 */
	public function getLineOfSight($maxDistance, $maxLength = 0, array $transparent = []){
		if($maxDistance > 120){
			$maxDistance = 120;
		}

		if(count($transparent) === 0){
			$transparent = null;
		}

		$blocks = [];
		$nextIndex = 0;

		foreach(VoxelRayTrace::inDirection($this->add(0, $this->eyeHeight, 0), $this->getDirectionVector(), $maxDistance) as $vector3){
			$block = $this->level->getBlockAt($vector3->x, $vector3->y, $vector3->z);
			$blocks[$nextIndex++] = $block;

			if($maxLength !== 0 and count($blocks) > $maxLength){
				array_shift($blocks);
				--$nextIndex;
			}

			$id = $block->getId();

			if($transparent === null){
				if($id !== 0){
					break;
				}
			}else{
				if(!isset($transparent[$id])){
					break;
				}
			}
		}

		return $blocks;
	}

	/**
	 * @param int	 $maxDistance
	 * @param array $transparent
	 *
	 * @return Block
	 */
	public function getTargetBlock($maxDistance, array $transparent = []){
		$line = $this->getLineOfSight($maxDistance, 1, $transparent);
		if(!empty($line)){
			return array_shift($line);
		}

		return null;
	}

	public function lookAt(Vector3 $target) : void{
		$horizontal = sqrt(($target->x - $this->x) ** 2 + ($target->z - $this->z) ** 2);
		if($target instanceof Living and $this->canBeBaby() and $this->isBaby()){
			$vertical = $target->getEyeHeight() - $this->getEyeHeight();
		}else{
			$vertical = $target->y - $this->y;
		}
		$this->pitch = -atan2($vertical, $horizontal) / M_PI * 180; //negative is up, positive is down

		$xDist = $target->x - $this->x;
		$zDist = $target->z - $this->z;
		$this->yaw = atan2($zDist, $xDist) / M_PI * 180 - 90;
		if($this->yaw < 0){
			$this->yaw += 360.0;
		}
	}
}
