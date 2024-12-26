<?php

/*
 *
 *    _______                                _
 *   |__   __|                              | |
 *      | | ___  ___ ___  ___ _ __ __ _  ___| |_
 *      | |/ _ \/ __/ __|/ _ \  __/ _` |/ __| __|
 *      | |  __/\__ \__ \  __/ | | (_| | (__| |_
 *      |_|\___||___/___/\___|_|  \__,_|\___|\__|
 *
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author Tesseract Team
 * @link http://www.github.com/TesseractTeam/Tesseract
 * 
 *
 */

namespace pocketmine\network\mcpe\protocol;

#include <rules/DataPacket.h>

class PlaySoundPacket extends DataPacket {

	const NETWORK_ID = ProtocolInfo::PLAY_SOUND_PACKET;

	const AMBIENT_WEATHER_THUNDER = "ambient.weather.thunder";
    const AMBIENT_WEATHER_LIGHTNING_IMPACT = "ambient.weather.lightning.impact";
    const AMBIENT_WEATHER_RAIN = "ambient.weather.rain";
    const BLOCK_FALSE_PERMISSIONS = "block.false_permissions";
    const BLOCK_END_PORTAL_SPAWN = "block.end_portal.spawn";
    const BLOCK_END_PORTAL_FRAME_FILL = "block.end_portal_frame.fill";
    const BLOCK_ITEMFRAME_ADD_ITEM = "block.itemframe.add_item";
    const BLOCK_ITEMFRAME_BREAK = "block.itemframe.break";
    const BLOCK_ITEMFRAME_PLACE = "block.itemframe.place";
    const BLOCK_ITEMFRAME_REMOVE_ITEM = "block.itemframe.remove_item";
    const BLOCK_ITEMFRAME_ROTATE_ITEM = "block.itemframe.rotate_item";
    const BLOCK_CHORUSFLOWER_DEATH = "block.chorusflower.death";
    const BLOCK_CHORUSFLOWER_GROW = "block.chorusflower.grow";
    const BUCKET_EMPTY_LAVA = "bucket.empty_lava";
    const BUCKET_EMPTY_WATER = "bucket.empty_water";
    const BUCKET_FILL_LAVA = "bucket.fill_lava";
    const BUCKET_FILL_WATER = "bucket.fill_water";
    const CAULDRON_EXPLODE = "cauldron.explode";
    const CAULDRON_DYEARMOR = "cauldron.dyearmor";
    const CAULDRON_CLEANARMOR = "cauldron.cleanarmor";
    const CAULDRON_CLEANBANNER = "cauldron.cleanbanner";
    const CAULDRON_FILLPOTION = "cauldron.fillpotion";
    const CAULDRON_TAKEPOTION = "cauldron.takepotion";
    const CAULDRON_FILLWATER = "cauldron.fillwater";
    const CAULDRON_TAKEWATER = "cauldron.takewater";
    const CAULDRON_ADDDYE = "cauldron.adddye";
    const DAMAGE_FALLBIG = "damage.fallbig";
    const DAMAGE_FALLSMALL = "damage.fallsmall";
    const ELYTRA_LOOP = "elytra.loop";
    const GAME_PLAYER_ATTACK_NODAMAGE = "game.player.attack.nodamage";
    const GAME_PLAYER_HURT = "game.player.hurt";
    const GAME_PLAYER_DIE = "game.player.die";
    const DIG_CLOTH = "dig.cloth";
    const DIG_GRASS = "dig.grass";
    const DIG_GRAVEL = "dig.gravel";
    const DIG_SAND = "dig.sand";
    const DIG_SNOW = "dig.snow";
    const DIG_STONE = "dig.stone";
    const DIG_WOOD = "dig.wood";
    const TILE_PISTON_IN = "tile.piston.in";
    const TILE_PISTON_OUT = "tile.piston.out";
    const FIRE_FIRE = "fire.fire";
    const FIRE_IGNITE = "fire.ignite";
    const LEASHKNOT_BREAK = "leashknot.break";
    const LEASHKNOT_PLACE = "leashknot.place";
    const FIREWORK_BLAST = "firework.blast";
    const FIREWORK_LARGE_BLAST = "firework.large_blast";
    const FIREWORK_LAUNCH = "firework.launch";
    const FIREWORK_SHOOT = "firework.shoot";
    const FIREWORK_TWINKLE = "firework.twinkle";
    const LIQUID_LAVA = "liquid.lava";
    const LIQUID_LAVAPOP = "liquid.lavapop";
    const LIQUID_WATER = "liquid.water";
    const MINECART_BASE = "minecart.base";
    const MINECART_INSIDE = "minecart.inside";
    const MOB_ARMOR_STAND_BREAK = "mob.armor_stand.break";
    const MOB_ARMOR_STAND_HIT = "mob.armor_stand.hit";
    const MOB_ARMOR_STAND_LAND = "mob.armor_stand.land";
    const MOB_ARMOR_STAND_PLACE = "mob.armor_stand.place";
    const MOB_BAT_DEATH = "mob.bat.death";
    const MOB_BAT_HURT = "mob.bat.hurt";
    const MOB_BAT_IDLE = "mob.bat.idle";
    const MOB_BAT_TAKEOFF = "mob.bat.takeoff";
    const MOB_BLAZE_BREATHE = "mob.blaze.breathe";
    const MOB_BLAZE_DEATH = "mob.blaze.death";
    const MOB_BLAZE_HIT = "mob.blaze.hit";
    const MOB_BLAZE_SHOOT = "mob.blaze.shoot";
    const MOB_CHICKEN_HURT = "mob.chicken.hurt";
    const MOB_CHICKEN_PLOP = "mob.chicken.plop";
    const MOB_CHICKEN_SAY = "mob.chicken.say";
    const MOB_CHICKEN_STEP = "mob.chicken.step";
    const MOB_COW_HURT = "mob.cow.hurt";
    const MOB_COW_SAY = "mob.cow.say";
    const MOB_COW_STEP = "mob.cow.step";
    const MOB_COW_MILK = "mob.cow.milk";
    const MOB_CREEPER_DEATH = "mob.creeper.death";
    const MOB_CREEPER_SAY = "mob.creeper.say";
    const MOB_ENDERMEN_DEATH = "mob.endermen.death";
    const MOB_ENDERMEN_HIT = "mob.endermen.hit";
    const MOB_ENDERMEN_IDLE = "mob.endermen.idle";
    const MOB_ENDERMEN_PORTAL = "mob.endermen.portal";
    const MOB_ENDERMEN_SCREAM = "mob.endermen.scream";
    const MOB_ENDERMEN_STARE = "mob.endermen.stare";
    const MOB_ENDERDRAGON_DEATH = "mob.enderdragon.death";
    const MOB_ENDERDRAGON_HIT = "mob.enderdragon.hit";
    const MOB_ENDERDRAGON_FLAP = "mob.enderdragon.flap";
    const MOB_ENDERDRAGON_GROWL = "mob.enderdragon.growl";
    const MOB_GHAST_AFFECTIONATE_SCREAM = "mob.ghast.affectionate_scream";
    const MOB_GHAST_CHARGE = "mob.ghast.charge";
    const MOB_GHAST_DEATH = "mob.ghast.death";
    const MOB_GHAST_FIREBALL = "mob.ghast.fireball";
    const MOB_GHAST_MOAN = "mob.ghast.moan";
    const MOB_GHAST_SCREAM = "mob.ghast.scream";
    const MOB_GUARDIAN_AMBIENT = "mob.guardian.ambient";
    const MOB_GUARDIAN_ATTACK_LOOP = "mob.guardian.attack_loop";
    const MOB_ELDERGUARDIAN_CURSE = "mob.elderguardian.curse";
    const MOB_ELDERGUARDIAN_DEATH = "mob.elderguardian.death";
    const MOB_ELDERGUARDIAN_HIT = "mob.elderguardian.hit";
    const MOB_ELDERGUARDIAN_IDLE = "mob.elderguardian.idle";
    const MOB_GUARDIAN_FLOP = "mob.guardian.flop";
    const MOB_GUARDIAN_DEATH = "mob.guardian.death";
    const MOB_GUARDIAN_HIT = "mob.guardian.hit";
    const MOB_GUARDIAN_LAND_DEATH = "mob.guardian.land_death";
    const MOB_GUARDIAN_LAND_HIT = "mob.guardian.land_hit";
    const MOB_GUARDIAN_LAND_IDLE = "mob.guardian.land_idle";
    const MOB_LLAMA_ANGRY = "mob.llama.angry";
    const MOB_LLAMA_DEATH = "mob.llama.death";
    const MOB_LLAMA_IDLE = "mob.llama.idle";
    const MOB_LLAMA_SPIT = "mob.llama.spit";
    const MOB_LLAMA_HURT = "mob.llama.hurt";
    const MOB_LLAMA_EAT = "mob.llama.eat";
    const MOB_LLAMA_STEP = "mob.llama.step";
    const MOB_LLAMA_SWAG = "mob.llama.swag";
    const MOB_HORSE_ANGRY = "mob.horse.angry";
    const MOB_HORSE_ARMOR = "mob.horse.armor";
    const MOB_HORSE_BREATHE = "mob.horse.breathe";
    const MOB_HORSE_DEATH = "mob.horse.death";
    const MOB_HORSE_DONKEY_ANGRY = "mob.horse.donkey.angry";
    const MOB_HORSE_DONKEY_DEATH = "mob.horse.donkey.death";
    const MOB_HORSE_DONKEY_HIT = "mob.horse.donkey.hit";
    const MOB_HORSE_DONKEY_IDLE = "mob.horse.donkey.idle";
    const MOB_HORSE_EAT = "mob.horse.eat";
    const MOB_HORSE_GALLOP = "mob.horse.gallop";
    const MOB_HORSE_HIT = "mob.horse.hit";
    const MOB_HORSE_IDLE = "mob.horse.idle";
    const MOB_HORSE_JUMP = "mob.horse.jump";
    const MOB_HORSE_LAND = "mob.horse.land";
    const MOB_HORSE_LEATHER = "mob.horse.leather";
    const MOB_HORSE_SKELETON_DEATH = "mob.horse.skeleton.death";
    const MOB_HORSE_SKELETON_HIT = "mob.horse.skeleton.hit";
    const MOB_HORSE_SKELETON_IDLE = "mob.horse.skeleton.idle";
    const MOB_HORSE_SOFT = "mob.horse.soft";
    const MOB_HORSE_WOOD = "mob.horse.wood";
    const MOB_HORSE_ZOMBIE_DEATH = "mob.horse.zombie.death";
    const MOB_HORSE_ZOMBIE_HIT = "mob.horse.zombie.hit";
    const MOB_HORSE_ZOMBIE_IDLE = "mob.horse.zombie.idle";
    const MOB_HUSK_AMBIENT = "mob.husk.ambient";
    const MOB_HUSK_DEATH = "mob.husk.death";
    const MOB_HUSK_HURT = "mob.husk.hurt";
    const MOB_HUSK_STEP = "mob.husk.step";
    const MOB_IRONGOLEM_THROW = "mob.irongolem.throw";
    const MOB_IRONGOLEM_DEATH = "mob.irongolem.death";
    const MOB_IRONGOLEM_HIT = "mob.irongolem.hit";
    const MOB_IRONGOLEM_WALK = "mob.irongolem.walk";
    const MOB_SHULKER_AMBIENT = "mob.shulker.ambient";
    const MOB_SHULKER_CLOSE = "mob.shulker.close";
    const MOB_SHULKER_DEATH = "mob.shulker.death";
    const MOB_SHULKER_CLOSE_HURT = "mob.shulker.close.hurt";
    const MOB_SHULKER_HURT = "mob.shulker.hurt";
    const MOB_SHULKER_OPEN = "mob.shulker.open";
    const MOB_SHULKER_SHOOT = "mob.shulker.shoot";
    const MOB_SHULKER_TELEPORT = "mob.shulker.teleport";
    const MOB_SHULKER_BULLET_HIT = "mob.shulker.bullet.hit";
    const MOB_MAGMACUBE_BIG = "mob.magmacube.big";
    const MOB_MAGMACUBE_JUMP = "mob.magmacube.jump";
    const MOB_MAGMACUBE_SMALL = "mob.magmacube.small";
    const MOB_PARROT_IDLE = "mob.parrot.idle";
    const MOB_PARROT_HURT = "mob.parrot.hurt";
    const MOB_PARROT_DEATH = "mob.parrot.death";
    const MOB_PARROT_STEP = "mob.parrot.step";
    const MOB_PARROT_EAT = "mob.parrot.eat";
    const MOB_PARROT_FLY = "mob.parrot.fly";
    const MOB_PIG_DEATH = "mob.pig.death";
    const MOB_PIG_BOOST = "mob.pig.boost";
    const MOB_PIG_SAY = "mob.pig.say";
    const MOB_PIG_STEP = "mob.pig.step";
    const MOB_RABBIT_HURT = "mob.rabbit.hurt";
    const MOB_RABBIT_IDLE = "mob.rabbit.idle";
    const MOB_RABBIT_HOP = "mob.rabbit.hop";
    const MOB_RABBIT_DEATH = "mob.rabbit.death";
    const MOB_SHEEP_SAY = "mob.sheep.say";
    const MOB_SHEEP_SHEAR = "mob.sheep.shear";
    const MOB_SHEEP_STEP = "mob.sheep.step";
    const MOB_SILVERFISH_HIT = "mob.silverfish.hit";
    const MOB_SILVERFISH_KILL = "mob.silverfish.kill";
    const MOB_SILVERFISH_SAY = "mob.silverfish.say";
    const MOB_SILVERFISH_STEP = "mob.silverfish.step";
    const MOB_ENDERMITE_HIT = "mob.endermite.hit";
    const MOB_ENDERMITE_KILL = "mob.endermite.kill";
    const MOB_ENDERMITE_SAY = "mob.endermite.say";
    const MOB_ENDERMITE_STEP = "mob.endermite.step";
    const MOB_SKELETON_DEATH = "mob.skeleton.death";
    const MOB_SKELETON_HURT = "mob.skeleton.hurt";
    const MOB_SKELETON_SAY = "mob.skeleton.say";
    const MOB_SKELETON_STEP = "mob.skeleton.step";
    const MOB_SLIME_BIG = "mob.slime.big";
    const MOB_SLIME_SMALL = "mob.slime.small";
    const MOB_SLIME_ATTACK = "mob.slime.attack";
    const MOB_SLIME_DEATH = "mob.slime.death";
    const MOB_SLIME_HURT = "mob.slime.hurt";
    const MOB_SLIME_JUMP = "mob.slime.jump";
    const MOB_SLIME_SQUISH = "mob.slime.squish";
    const MOB_SNOWGOLEM_DEATH = "mob.snowgolem.death";
    const MOB_SNOWGOLEM_HURT = "mob.snowgolem.hurt";
    const MOB_SNOWGOLEM_SHOOT = "mob.snowgolem.shoot";
    const MOB_SPIDER_DEATH = "mob.spider.death";
    const MOB_SPIDER_SAY = "mob.spider.say";
    const MOB_SPIDER_STEP = "mob.spider.step";
    const MOB_SQUID_AMBIENT = "mob.squid.ambient";
    const MOB_SQUID_DEATH = "mob.squid.death";
    const MOB_SQUID_HURT = "mob.squid.hurt";
    const MOB_STRAY_AMBIENT = "mob.stray.ambient";
    const MOB_STRAY_DEATH = "mob.stray.death";
    const MOB_STRAY_HURT = "mob.stray.hurt";
    const MOB_STRAY_STEP = "mob.stray.step";
    const MOB_VILLAGER_DEATH = "mob.villager.death";
    const MOB_VILLAGER_HAGGLE = "mob.villager.haggle";
    const MOB_VILLAGER_HIT = "mob.villager.hit";
    const MOB_VILLAGER_IDLE = "mob.villager.idle";
    const MOB_VILLAGER_NO = "mob.villager.no";
    const MOB_VILLAGER_YES = "mob.villager.yes";
    const MOB_VINDICATOR_DEATH = "mob.vindicator.death";
    const MOB_VINDICATOR_HURT = "mob.vindicator.hurt";
    const MOB_VINDICATOR_IDLE = "mob.vindicator.idle";
    const MOB_EVOCATION_FANGS_ATTACK = "mob.evocation_fangs.attack";
    const MOB_EVOCATION_ILLAGER_AMBIENT = "mob.evocation_illager.ambient";
    const MOB_EVOCATION_ILLAGER_CAST_SPELL = "mob.evocation_illager.cast_spell";
    const MOB_EVOCATION_ILLAGER_DEATH = "mob.evocation_illager.death";
    const MOB_EVOCATION_ILLAGER_HURT = "mob.evocation_illager.hurt";
    const MOB_EVOCATION_ILLAGER_PREPARE_ATTACK = "mob.evocation_illager.prepare_attack";
    const MOB_EVOCATION_ILLAGER_PREPARE_SUMMON = "mob.evocation_illager.prepare_summon";
    const MOB_EVOCATION_ILLAGER_PREPARE_WOLOLO = "mob.evocation_illager.prepare_wololo";
    const MOB_VEX_AMBIENT = "mob.vex.ambient";
    const MOB_VEX_DEATH = "mob.vex.death";
    const MOB_VEX_HURT = "mob.vex.hurt";
    const MOB_VEX_CHARGE = "mob.vex.charge";
    const MOB_WITCH_AMBIENT = "mob.witch.ambient";
    const MOB_WITCH_DEATH = "mob.witch.death";
    const MOB_WITCH_HURT = "mob.witch.hurt";
    const MOB_WITCH_DRINK = "mob.witch.drink";
    const MOB_WITCH_THROW = "mob.witch.throw";
    const MOB_WITHER_AMBIENT = "mob.wither.ambient";
    const MOB_WITHER_BREAK_BLOCK = "mob.wither.break_block";
    const MOB_WITHER_DEATH = "mob.wither.death";
    const MOB_WITHER_HURT = "mob.wither.hurt";
    const MOB_WITHER_SHOOT = "mob.wither.shoot";
    const MOB_WITHER_SPAWN = "mob.wither.spawn";
    const MOB_WOLF_BARK = "mob.wolf.bark";
    const MOB_WOLF_DEATH = "mob.wolf.death";
    const MOB_WOLF_GROWL = "mob.wolf.growl";
    const MOB_WOLF_HURT = "mob.wolf.hurt";
    const MOB_WOLF_PANTING = "mob.wolf.panting";
    const MOB_WOLF_SHAKE = "mob.wolf.shake";
    const MOB_WOLF_STEP = "mob.wolf.step";
    const MOB_WOLF_WHINE = "mob.wolf.whine";
    const MOB_CAT_HISS = "mob.cat.hiss";
    const MOB_CAT_HIT = "mob.cat.hit";
    const MOB_CAT_MEOW = "mob.cat.meow";
    const MOB_CAT_PURR = "mob.cat.purr";
    const MOB_CAT_PURREOW = "mob.cat.purreow";
    const MOB_POLARBEAR_BABY_IDLE = "mob.polarbear_baby.idle";
    const MOB_POLARBEAR_IDLE = "mob.polarbear.idle";
    const MOB_POLARBEAR_STEP = "mob.polarbear.step";
    const MOB_POLARBEAR_WARNING = "mob.polarbear.warning";
    const MOB_POLARBEAR_HURT = "mob.polarbear.hurt";
    const MOB_POLARBEAR_DEATH = "mob.polarbear.death";
    const MOB_ZOMBIE_DEATH = "mob.zombie.death";
    const MOB_ZOMBIE_HURT = "mob.zombie.hurt";
    const MOB_ZOMBIE_REMEDY = "mob.zombie.remedy";
    const MOB_ZOMBIE_UNFECT = "mob.zombie.unfect";
    const MOB_ZOMBIE_SAY = "mob.zombie.say";
    const MOB_ZOMBIE_STEP = "mob.zombie.step";
    const MOB_ZOMBIE_WOOD = "mob.zombie.wood";
    const MOB_ZOMBIE_WOODBREAK = "mob.zombie.woodbreak";
    const MOB_ZOMBIEPIG_ZPIG = "mob.zombiepig.zpig";
    const MOB_ZOMBIEPIG_ZPIGANGRY = "mob.zombiepig.zpigangry";
    const MOB_ZOMBIEPIG_ZPIGDEATH = "mob.zombiepig.zpigdeath";
    const MOB_ZOMBIEPIG_ZPIGHURT = "mob.zombiepig.zpighurt";
    const MOB_ZOMBIE_VILLAGER_SAY = "mob.zombie_villager.say";
    const MOB_ZOMBIE_VILLAGER_DEATH = "mob.zombie_villager.death";
    const MOB_ZOMBIE_VILLAGER_HURT = "mob.zombie_villager.hurt";
    const NOTE_BASS = "note.bass";
    const NOTE_BASSATTACK = "note.bassattack";
    const NOTE_BD = "note.bd";
    const NOTE_HARP = "note.harp";
    const NOTE_HAT = "note.hat";
    const NOTE_PLING = "note.pling";
    const NOTE_SNARE = "note.snare";
    const PORTAL_PORTAL = "portal.portal";
    const PORTAL_TRAVEL = "portal.travel";
    const PORTAL_TRIGGER = "portal.trigger";
    const RANDOM_ANVIL_BREAK = "random.anvil_break";
    const RANDOM_ANVIL_LAND = "random.anvil_land";
    const RANDOM_ANVIL_USE = "random.anvil_use";
    const RANDOM_BOW = "random.bow";
    const RANDOM_BOWHIT = "random.bowhit";
    const RANDOM_BREAK = "random.break";
    const RANDOM_BURP = "random.burp";
    const RANDOM_CHESTCLOSED = "random.chestclosed";
    const RANDOM_CHESTOPEN = "random.chestopen";
    const RANDOM_SHULKERBOXCLOSED = "random.shulkerboxclosed";
    const RANDOM_SHULKERBOXOPEN = "random.shulkerboxopen";
    const RANDOM_CLICK = "random.click";
    const RANDOM_DOOR_CLOSE = "random.door_close";
    const RANDOM_DOOR_OPEN = "random.door_open";
    const RANDOM_DRINK = "random.drink";
    const RANDOM_EAT = "random.eat";
    const RANDOM_EXPLODE = "random.explode";
    const RANDOM_FIZZ = "random.fizz";
    const RANDOM_FUSE = "random.fuse";
    const RANDOM_GLASS = "random.glass";
    const RANDOM_LEVELUP = "random.levelup";
    const RANDOM_ORB = "random.orb";
    const RANDOM_POP = "random.pop";
    const RANDOM_POP2 = "random.pop2";
    const RANDOM_SPLASH = "random.splash";
    const RANDOM_SWIM = "random.swim";
    const RANDOM_HURT = "random.hurt";
    const RANDOM_TOAST = "random.toast";
    const RANDOM_TOTEM = "random.totem";
    const CAMERA_TAKE_PICTURE = "camera.take_picture";
    const USE_LADDER = "use.ladder";
    const HIT_LADDER = "hit.ladder";
    const FALL_LADDER = "fall.ladder";
    const STEP_LADDER = "step.ladder";
    const USE_CLOTH = "use.cloth";
    const HIT_CLOTH = "hit.cloth";
    const FALL_CLOTH = "fall.cloth";
    const STEP_CLOTH = "step.cloth";
    const USE_GRASS = "use.grass";
    const HIT_GRASS = "hit.grass";
    const FALL_GRASS = "fall.grass";
    const STEP_GRASS = "step.grass";
    const USE_GRAVEL = "use.gravel";
    const HIT_GRAVEL = "hit.gravel";
    const FALL_GRAVEL = "fall.gravel";
    const STEP_GRAVEL = "step.gravel";
    const USE_SAND = "use.sand";
    const HIT_SAND = "hit.sand";
    const FALL_SAND = "fall.sand";
    const STEP_SAND = "step.sand";
    const USE_SLIME = "use.slime";
    const HIT_SLIME = "hit.slime";
    const FALL_SLIME = "fall.slime";
    const STEP_SLIME = "step.slime";
    const USE_SNOW = "use.snow";
    const HIT_SNOW = "hit.snow";
    const FALL_SNOW = "fall.snow";
    const STEP_SNOW = "step.snow";
    const USE_STONE = "use.stone";
    const HIT_STONE = "hit.stone";
    const FALL_STONE = "fall.stone";
    const STEP_STONE = "step.stone";
    const USE_WOOD = "use.wood";
    const HIT_WOOD = "hit.wood";
    const FALL_WOOD = "fall.wood";
    const STEP_WOOD = "step.wood";
    const JUMP_CLOTH = "jump.cloth";
    const JUMP_GRASS = "jump.grass";
    const JUMP_GRAVEL = "jump.gravel";
    const JUMP_SAND = "jump.sand";
    const JUMP_SNOW = "jump.snow";
    const JUMP_STONE = "jump.stone";
    const JUMP_WOOD = "jump.wood";
    const JUMP_SLIME = "jump.slime";
    const LAND_CLOTH = "land.cloth";
    const LAND_GRASS = "land.grass";
    const LAND_GRAVEL = "land.gravel";
    const LAND_SAND = "land.sand";
    const LAND_SNOW = "land.snow";
    const LAND_STONE = "land.stone";
    const LAND_WOOD = "land.wood";
    const LAND_SLIME = "land.slime";
    const VR_STUTTERTURN = "vr.stutterturn";
    const RECORD_13 = "record.13";
    const RECORD_CAT = "record.cat";
    const RECORD_BLOCKS = "record.blocks";
    const RECORD_CHIRP = "record.chirp";
    const RECORD_FAR = "record.far";
    const RECORD_MALL = "record.mall";
    const RECORD_MELLOHI = "record.mellohi";
    const RECORD_STAL = "record.stal";
    const RECORD_STRAD = "record.strad";
    const RECORD_WARD = "record.ward";
    const RECORD_11 = "record.11";
    const RECORD_WAIT = "record.wait";
    const MUSIC_MENU = "music.menu";
    const MUSIC_GAME = "music.game";
    const MUSIC_GAME_CREATIVE = "music.game.creative";
    const MUSIC_GAME_END = "music.game.end";
    const MUSIC_GAME_ENDBOSS = "music.game.endboss";
	const MUSIC_GAME_NETHER = "music.game.nether";
	const MUSIC_GAME_CREDITS = "music.game.credits";

	/** @var string */
	public $sound;
	/** @var float */
	public $x;
	/** @var float */
	public $y;
	/** @var float */
	public $z;
	/** @var float */
	public $volume;
	/** @var float */
	public $float;

	/**
	 *
	 */
	public function decode(): void{
		$this->sound = $this->getString();
		$this->getBlockCoords($this->x, $this->y, $this->z);
		$this->x /= 8;
		$this->y /= 8;
		$this->z /= 8;
		$this->volume = $this->getLFloat();
		$this->float = $this->getLFloat();
	}

	/**
	 *
	 */
	public function encode(): void{
		$this->reset();
		$this->putString($this->sound);
		$this->putBlockCoords((int) ($this->x * 8), (int) ($this->y * 8), (int) ($this->z * 8));
		$this->putLFloat($this->volume);
		$this->putLFloat($this->float);
	}

	/**
	 * @return string Current packet name
	 */
	public function getName(): string{
		return "PlaySoundPacket";
	}

}
