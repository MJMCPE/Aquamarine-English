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

namespace pocketmine\item;

use pocketmine\entity\Effect;
use pocketmine\entity\Entity;
use pocketmine\entity\Human;

class SplashPotion extends Item { 

	const WATER_BOTTLE = 0;
	const MUNDANE = 1;
	const MUNDANE_EXTENDED = 2;
	const THICK = 3;
	const AWKWARD = 4;

	const NIGHT_VISION = 5;
	const NIGHT_VISION_T = 6;
	const INVISIBILITY = 7;
	const INVISIBILITY_T = 8;
	const LEAPING = 9;
	const LEAPING_T = 10;
	const LEAPING_TWO = 11;
	const FIRE_RESISTANCE = 12;
	const FIRE_RESISTANCE_T = 13;
	const SWIFTNESS = 14;
	const SWIFTNESS_T = 15;
	const SWIFTNESS_TWO = 16;
	const SLOWNESS = 17;
	const SLOWNESS_T = 18;
	const WATER_BREATHING = 19;
	const WATER_BREATHING_T = 20;
	const HEALING = 21;
	const HEALING_TWO = 22;
	const HARMING = 23;
	const HARMING_TWO = 24;
	const POISON = 25;
	const POISON_T = 26;
	const POISON_TWO = 27;
	const REGENERATION = 28;
	const REGENERATION_T = 29;
	const REGENERATION_TWO = 30;
	const STRENGTH = 31;
	const STRENGTH_T = 32;
	const STRENGTH_TWO = 33;
	const WEAKNESS = 34;
	const WEAKNESS_T = 35;
	const DECAY = 36; //TODO

	const POTIONS = [
		self::WATER_BOTTLE => false,
		self::MUNDANE => false,
		self::MUNDANE_EXTENDED => false,
		self::THICK => false,
		self::AWKWARD => false,

		self::NIGHT_VISION => [Effect::NIGHT_VISION, (135 * 20), 0],
		self::NIGHT_VISION_T => [Effect::NIGHT_VISION, (360 * 20), 0],

		self::INVISIBILITY => [Effect::INVISIBILITY, (135 * 20), 0],
		self::INVISIBILITY_T => [Effect::INVISIBILITY, (360 * 20), 0],

		self::LEAPING => [Effect::JUMP, (135 * 20), 0],
		self::LEAPING_T => [Effect::JUMP, (360 * 20), 0],
		self::LEAPING_TWO => [Effect::JUMP, (67 * 20), 1],

		self::FIRE_RESISTANCE => [Effect::FIRE_RESISTANCE, (135 * 20), 0],
		self::FIRE_RESISTANCE_T => [Effect::FIRE_RESISTANCE, (360 * 20), 0],

		self::SWIFTNESS => [Effect::SPEED, (135 * 20), 0],
		self::SWIFTNESS_T => [Effect::SPEED, (360 * 20), 0],
		self::SWIFTNESS_TWO => [Effect::SPEED, (67 * 20), 1],

		self::SLOWNESS => [Effect::SLOWNESS, (67 * 20), 0],
		self::SLOWNESS_T => [Effect::SLOWNESS, (180 * 20), 0],

		self::WATER_BREATHING => [Effect::WATER_BREATHING, (135 * 20), 0],
		self::WATER_BREATHING_T => [Effect::WATER_BREATHING, (360 * 20), 0],

		self::HEALING => [Effect::HEALING, (1), 0],
		self::HEALING_TWO => [Effect::HEALING, (1), 1],

		self::HARMING => [Effect::HARMING, (1), 0],
		self::HARMING_TWO => [Effect::HARMING, (1), 1],

		self::POISON => [Effect::POISON, (33 * 20), 0],
		self::POISON_T => [Effect::POISON, (90 * 20), 0],
		self::POISON_TWO => [Effect::POISON, (16 * 20), 1],

		self::REGENERATION => [Effect::REGENERATION, (33 * 20), 0],
		self::REGENERATION_T => [Effect::REGENERATION, (90 * 20), 0],
		self::REGENERATION_TWO => [Effect::REGENERATION, (16 * 20), 1],

		self::STRENGTH => [Effect::STRENGTH, (135 * 20), 0],
		self::STRENGTH_T => [Effect::STRENGTH, (360 * 20), 0],
		self::STRENGTH_TWO => [Effect::STRENGTH, (67 * 20), 1],

		self::WEAKNESS => [Effect::WEAKNESS, (67 * 20), 0],
		self::WEAKNESS_T => [Effect::WEAKNESS, (18 * 20), 0]
	];

	/**
	 * SplashPotion constructor.
	 *
	 * @param int $meta
	 * @param int $count
	 */
	public function __construct(int $meta = 0, int $count = 1)
	{
		parent::__construct(self::SPLASH_POTION, $meta, $count, $this->getNameByMeta($meta));
	}

	/**
	 * @param int $meta
	 *
	 * @return array
	 */
	public static function getColor(int $meta): array
	{
		$effectId = self::getEffectId($meta);
		if($effectId === 0){
			return [0, 0, 0];
		}

		$effect = Effect::getEffect($effectId);
    return $effect !== null ? $effect->getColor() : [0, 0, 0];
	}

	/**
	 * @return int
	 */
	public function getMaxStackSize(): int
	{
		return 1;
	}

	/**
	 * @return bool
	 */
	public function canBeConsumed(): bool
	{
		return $this->meta > 0;
	}

	/**
	 * @param Entity $entity
	 *
	 * @return bool
	 */
	public function canBeConsumedBy(Entity $entity): bool
	{
		return $entity instanceof Human;
	}

	/**
	 * @return array
	 */
	public function getEffects(): array
	{
		return self::getEffectsById($this->meta);
	}

	/**
	 * @param int $id
	 *
	 * @return Effect[]
	 */
	public static function getEffectsById(int $id): array
	{
		if($id < 5){
      return [];
    }

		$potionData = self::POTIONS[$id] ?? null;
		if($potionData === null or count($potionData) !== 3){
      return [];
    }

		return [
			Effect::getEffect($potionData[0])
				->setDuration($potionData[1])
				->setAmplifier($potionData[2])
    ];
	}

	/**
	 * @param int $meta
	 *
	 * @return int
	 */
	public static function getEffectId(int $meta): int
	{
		switch($meta){
			case self::INVISIBILITY:
			case self::INVISIBILITY_T:
				return Effect::INVISIBILITY;
			case self::LEAPING:
			case self::LEAPING_T:
			case self::LEAPING_TWO:
				return Effect::JUMP;
			case self::FIRE_RESISTANCE:
			case self::FIRE_RESISTANCE_T:
				return Effect::FIRE_RESISTANCE;
			case self::SWIFTNESS:
			case self::SWIFTNESS_T:
			case self::SWIFTNESS_TWO:
				return Effect::SPEED;
			case self::SLOWNESS:
			case self::SLOWNESS_T:
				return Effect::SLOWNESS;
			case self::WATER_BREATHING:
			case self::WATER_BREATHING_T:
				return Effect::WATER_BREATHING;
			case self::HARMING:
			case self::HARMING_TWO:
				return Effect::HARMING;
			case self::POISON:
			case self::POISON_T:
			case self::POISON_TWO:
				return Effect::POISON;
			case self::HEALING:
			case self::HEALING_TWO:
				return Effect::HEALING;
			case self::NIGHT_VISION:
			case self::NIGHT_VISION_T:
				return Effect::NIGHT_VISION;
			case self::REGENERATION:
			case self::REGENERATION_T:
			case self::REGENERATION_TWO:
				return Effect::REGENERATION;
			default:
				return 0;
		}
	}

	/**
	 * @param int $meta
	 *
	 * @return string
	 */
	public function getNameByMeta(int $meta): string
	{
		return "Splash " . Potion::getNameByMeta($meta);
	}


}