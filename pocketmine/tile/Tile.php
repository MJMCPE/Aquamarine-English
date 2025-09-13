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

/**
 * All the Tile classes and related classes
 */

namespace pocketmine\tile;

use pocketmine\event\Timings;
use pocketmine\level\Level;
use pocketmine\level\Position;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\Server;

abstract class Tile extends Position {

	public const string BREWING_STAND = "BrewingStand";
	public const string CHEST = "Chest";
	public const string ENCHANT_TABLE = "EnchantTable";
	public const string FLOWER_POT = "FlowerPot";
	public const string FURNACE = "Furnace";
	public const string MOB_SPAWNER = "MobSpawner";
	public const string SIGN = "Sign";
	public const string SKULL = "Skull";
	public const string ITEM_FRAME = "ItemFrame";
	public const string DISPENSER = "Dispenser";
	public const string DROPPER = "Dropper";
	public const string CAULDRON = "Cauldron";
	public const string HOPPER = "Hopper";
	public const string BEACON = "Beacon";
	public const string ENDER_CHEST = "EnderChest";
	public const string BED = "Bed";
	public const string DAY_LIGHT_DETECTOR = "DLDetector";
	public const string SHULKER_BOX = "ShulkerBox";
	public const string PISTON_ARM = "PistonArm";

	public static $tileCount = 1;

	private static $knownTiles = [];
	private static $shortNames = [];

	public $name;
	public $id;
	public $closed = false;
	public $namedtag;
	protected $lastUpdate;
	public $server;
	protected $timings;

	public static function init(){
		self::registerTile(Beacon::class);
		self::registerTile(Bed::class);
		self::registerTile(BrewingStand::class);
		self::registerTile(Cauldron::class);
		self::registerTile(Chest::class);
		self::registerTile(Dispenser::class);
		self::registerTile(DLDetector::class);
		self::registerTile(Dropper::class);
		self::registerTile(EnchantTable::class);
		self::registerTile(EnderChest::class);
		self::registerTile(FlowerPot::class);
		self::registerTile(Furnace::class);
		self::registerTile(Hopper::class);
		self::registerTile(ItemFrame::class);
		self::registerTile(MobSpawner::class);
		self::registerTile(Sign::class);
		self::registerTile(Skull::class);
		self::registerTile(ShulkerBox::class);
		self::registerTile(PistonArm::class);
	}

	/**
	 * @param string			$type
	 * @param Level			 $level
	 * @param CompoundTag $nbt
	 * @param array			 $args
	 *
	 * @return Tile
	 */
	public static function createTile($type, Level $level, CompoundTag $nbt, ...$args){
		if(isset(self::$knownTiles[$type])){
			$class = self::$knownTiles[$type];
			return new $class($level, $nbt, ...$args);
		}

		return null;
	}

	/**
	 * @param $className
	 *
	 * @return bool
	 */
	public static function registerTile(string $className){
		$class = new \ReflectionClass($className);
		if(is_a($className, Tile::class, true) and !$class->isAbstract()){
			self::$knownTiles[$class->getShortName()] = $className;
			self::$shortNames[$className] = $class->getShortName();
			return true;
		}

		return false;
	}


	/**
	 * Returns the short save name
	 */
	public static function getSaveId() : string{
		if(!isset(self::$shortNames[static::class])){
			throw new \InvalidStateException("Tile is not registered");
		}

		return self::$shortNames[static::class];
	}

	/**
	 * Tile constructor.
	 *
	 * @param Level			 $level
	 * @param CompoundTag $nbt
	 */
	public function __construct(Level $level, CompoundTag $nbt){
		$this->timings = Timings::getTileEntityTimings($this);

		$this->namedtag = $nbt;
		$this->server = $level->getServer();
		$this->setLevel($level);

		$this->name = "";
		$this->lastUpdate = microtime(true);
		$this->id = Tile::$tileCount++;
		$this->x = (int) $this->namedtag["x"];
		$this->y = (int) $this->namedtag["y"];
		$this->z = (int) $this->namedtag["z"];

		$this->getLevel()->addTile($this);
	}

	/**
	 * @return int
	 */
	public function getId(){
		return $this->id;
	}

	public function saveNBT(){
		$this->namedtag->id = new StringTag("id", static::getSaveId());
		$this->namedtag->x = new IntTag("x", $this->x);
		$this->namedtag->y = new IntTag("y", $this->y);
		$this->namedtag->z = new IntTag("z", $this->z);
	}

	public function getBlock(){
		return $this->level->getBlockAt($this->x, $this->y, $this->z);
	}

	/**
	 * @return bool
	 */
	public function onUpdate(int $currentTick): bool{
		return false;
	}

	public function getServer(): Server
	{
		return $this->server;
	}

	public final function scheduleUpdate(){
		if($this->closed){
			throw new \InvalidStateException("Cannot schedule update on garbage tile " . get_class($this));
		}
		$this->level->updateTiles[$this->id] = $this;
	}

	public function isClosed() : bool{
		return $this->closed;
	}

	public function __destruct(){
		$this->close();
	}

	public function close(){
		if(!$this->closed){
			$this->closed = true;

			if($this->isValid()){
				$this->level->removeTile($this);
				$this->setLevel(null);
			}

			$this->namedtag = null;
		}
	}

	public function getName() : string{
		return $this->name;
	}

}
