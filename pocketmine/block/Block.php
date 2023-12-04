<?php

/*
 *
 *  _____            _               _____
 * / ____|          (_)             |  __ \
 *| |  __  ___ _ __  _ ___ _   _ ___| |__) | __ ___
 *| | |_ |/ _ \ '_ \| / __| | | / __|  ___/ '__/ _ \
 *| |__| |  __/ | | | \__ \ |_| \__ \ |   | | | (_) |
 * \_____|\___|_| |_|_|___/\__, |___/_|   |_|  \___/
 *                         __/ |
 *                        |___/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author GenisysPro
 * @link https://github.com/GenisysPro/GenisysPro
 *
 *
*/

/**
 * All Block classes are in here
 */
namespace pocketmine\block;

use pocketmine\entity\Entity;

use pocketmine\item\Item;
use pocketmine\item\Tool;
use pocketmine\level\Level;
use pocketmine\level\Position;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\RayTraceResult;
use pocketmine\math\Vector3;
use pocketmine\metadata\Metadatable;
use pocketmine\metadata\MetadataValue;
use pocketmine\event\entity\EntityBlockBounceEvent;
use pocketmine\Player;
use pocketmine\Server;
use pocketmine\plugin\Plugin;

class Block extends Position implements BlockIds, Metadatable{

	/** @var \SplFixedArray */
	public static $list = null;
	/** @var \SplFixedArray */
	public static $fullList = null;

	/** @var \SplFixedArray */
	public static $light = null;
	/** @var \SplFixedArray */
	public static $lightFilter = null;
	/** @var \SplFixedArray */
	public static $solid = null;
	/** @var \SplFixedArray */
	public static $hardness = null;
	/** @var \SplFixedArray */
	public static $transparent = null;
    /** @var \SplFixedArray */
    public static $diffusesSkyLight = null;
    /** @var \SplFixedArray */
	public static $blastResistance = null;

	public static $hasEntityCollision = null;

	protected int $id;
	protected $meta = 0;

	/** @var AxisAlignedBB */
	public $boundingBox = null;

	/** @var AxisAlignedBB[]|null */
	protected $collisionBoxes = null;

	public static function init(){
		if(self::$list === null){
			self::$list = new \SplFixedArray(256);
			self::$fullList = new \SplFixedArray(4096);
			self::$light = new \SplFixedArray(256);
			self::$lightFilter = new \SplFixedArray(256);
			self::$solid = new \SplFixedArray(256);
			self::$hardness = new \SplFixedArray(256);
			self::$transparent = new \SplFixedArray(256);
      self::$diffusesSkyLight = new \SplFixedArray(256);
      self::$blastResistance = new \SplFixedArray(256);
			self::$hasEntityCollision = new \SplFixedArray(256);

			self::registerBlock(new AcaciaDoor());
			self::registerBlock(new AcaciaWoodStairs());
			self::registerBlock(new ActivatorRail());
			self::registerBlock(new Air());
			self::registerBlock(new Anvil());
			self::registerBlock(new Beacon());
			self::registerBlock(new Bed());
			self::registerBlock(new Bedrock());
			self::registerBlock(new Beetroot());
			self::registerBlock(new BirchDoor());
			self::registerBlock(new BirchWoodStairs());
			self::registerBlock(new BlackGlazedTerracotta());
			self::registerBlock(new BlueGlazedTerracotta());
			self::registerBlock(new Bookshelf());
			self::registerBlock(new BrewingStand());
			self::registerBlock(new BrickStairs());
			self::registerBlock(new Bricks());
			self::registerBlock(new BrownGlazedTerracotta());
			self::registerBlock(new BrownMushroom());
			self::registerBlock(new BrownMushroomBlock());
			self::registerBlock(new BurningFurnace());
			self::registerBlock(new Cactus());
			self::registerBlock(new Cake());
			self::registerBlock(new Carpet());
			self::registerBlock(new Carrot());
			self::registerBlock(new Cauldron());
			self::registerBlock(new Chest());
			self::registerBlock(new ChorusFlower());
			self::registerBlock(new ChorusPlant());
			self::registerBlock(new Clay());
			self::registerBlock(new Coal());
			self::registerBlock(new CoalOre());
			self::registerBlock(new Cobblestone());
			self::registerBlock(new CobblestoneStairs());
			self::registerBlock(new Cobweb());
			self::registerBlock(new CocoaBlock());
			self::registerBlock(new CommandBlock());
			self::registerBlock(new Concrete());
			self::registerBlock(new ConcretePowder());
			self::registerBlock(new CyanGlazedTerracotta());
			self::registerBlock(new Dandelion());
			self::registerBlock(new DarkOakDoor());
			self::registerBlock(new DarkOakWoodStairs());
			self::registerBlock(new DaylightDetector());
			self::registerBlock(new DaylightDetectorInverted());
			self::registerBlock(new DeadBush());
			self::registerBlock(new DetectorRail());
			self::registerBlock(new Diamond());
			self::registerBlock(new DiamondOre());
			self::registerBlock(new Dirt());
			self::registerBlock(new Dispenser());
			self::registerBlock(new DoublePlant());
			self::registerBlock(new DoubleRedSandstoneSlab());
			self::registerBlock(new DoubleSlab());
			self::registerBlock(new DoubleWoodSlab());
			self::registerBlock(new DragonEgg());
			self::registerBlock(new Dropper());
			self::registerBlock(new Emerald());
			self::registerBlock(new EmeraldOre());
			self::registerBlock(new EnchantingTable());
			self::registerBlock(new EndPortal());
			self::registerBlock(new EndGateway());
			self::registerBlock(new EndPortalFrame());
			self::registerBlock(new EndRod());
			self::registerBlock(new EndStone());
			self::registerBlock(new EndStoneBricks());
			self::registerBlock(new EnderChest());
			self::registerBlock(new Farmland());
			self::registerBlock(new Fence());
			self::registerBlock(new FenceGate());
			self::registerBlock(new FenceGateAcacia());
			self::registerBlock(new FenceGateBirch());
			self::registerBlock(new FenceGateDarkOak());
			self::registerBlock(new FenceGateJungle());
			self::registerBlock(new FenceGateSpruce());
			self::registerBlock(new Fire());
			self::registerBlock(new Flower());
			self::registerBlock(new FlowerPot());
			self::registerBlock(new Furnace());
			self::registerBlock(new Glass());
			self::registerBlock(new GlassPane());
			self::registerBlock(new GlowingObsidian());
			self::registerBlock(new GlowingRedstoneOre());
			self::registerBlock(new Glowstone());
			self::registerBlock(new Gold());
			self::registerBlock(new GoldOre());
			self::registerBlock(new Grass());
			self::registerBlock(new GrassPath());
			self::registerBlock(new Gravel());
			self::registerBlock(new GrayGlazedTerracotta());
			self::registerBlock(new GreenGlazedTerracotta());
			self::registerBlock(new HardenedClay());
			self::registerBlock(new HayBale());
			self::registerBlock(new HeavyWeightedPressurePlate());
			self::registerBlock(new Hopper());
			self::registerBlock(new Ice());
			self::registerBlock(new InvisibleBedrock());
			self::registerBlock(new Iron());
			self::registerBlock(new IronBars());
			self::registerBlock(new IronDoor());
			self::registerBlock(new IronOre());
			self::registerBlock(new IronTrapdoor());
			self::registerBlock(new ItemFrame());
			self::registerBlock(new JungleDoor());
			self::registerBlock(new JungleWoodStairs());
			self::registerBlock(new Ladder());
			self::registerBlock(new Lapis());
			self::registerBlock(new LapisOre());
			self::registerBlock(new Lava());
			self::registerBlock(new Leaves());
			self::registerBlock(new Leaves2());
			self::registerBlock(new Lever());
			self::registerBlock(new LightBlueGlazedTerracotta());
			self::registerBlock(new LightWeightedPressurePlate());
			self::registerBlock(new LimeGlazedTerracotta());
			self::registerBlock(new LitPumpkin());
			self::registerBlock(new LitRedstoneLamp());
			self::registerBlock(new MagentaGlazedTerracotta());
			self::registerBlock(new MagmaBlock());
			self::registerBlock(new Melon());
			self::registerBlock(new MelonStem());
			self::registerBlock(new MonsterSpawner());
			self::registerBlock(new MossStone());
			self::registerBlock(new Mycelium());
			self::registerBlock(new NetherBrick());
			self::registerBlock(new NetherBrickFence());
			self::registerBlock(new NetherBrickStairs());
			self::registerBlock(new NetherQuartzOre());
			self::registerBlock(new NetherReactor());
			self::registerBlock(new NetherWart());
			self::registerBlock(new Netherrack());
			self::registerBlock(new Noteblock());
			self::registerBlock(new Obsidian());
			self::registerBlock(new OrangeGlazedTerracotta());
			self::registerBlock(new PackedIce());
			self::registerBlock(new PinkGlazedTerracotta());
			self::registerBlock(new Piston());
			self::registerBlock(new PistonHead());
			self::registerBlock(new Planks());
			self::registerBlock(new Podzol());
			self::registerBlock(new Portal());
			self::registerBlock(new Potato());
			self::registerBlock(new PoweredRail());
			self::registerBlock(new PoweredRepeater());
			self::registerBlock(new Prismarine());
			self::registerBlock(new Pumpkin());
			self::registerBlock(new PumpkinStem());
			self::registerBlock(new PurpleGlazedTerracotta());
			self::registerBlock(new Purpur());
			self::registerBlock(new PurpurStairs());
			self::registerBlock(new Quartz());
			self::registerBlock(new QuartzStairs());
			self::registerBlock(new Rail());
			self::registerBlock(new RedGlazedTerracotta());
			self::registerBlock(new RedMushroom());
			self::registerBlock(new RedMushroomBlock());
			self::registerBlock(new RedSandstone());
			self::registerBlock(new RedSandstoneSlab());
			self::registerBlock(new RedSandstoneStairs());
			self::registerBlock(new Redstone());
			self::registerBlock(new RedstoneLamp());
			self::registerBlock(new RedstoneOre());
			self::registerBlock(new RedstoneTorch());
			self::registerBlock(new RedstoneWire());
			self::registerBlock(new Sand());
			self::registerBlock(new Sandstone());
			self::registerBlock(new SandstoneStairs());
			self::registerBlock(new Sapling());
			self::registerBlock(new SeaLantern());
			self::registerBlock(new ShulkerBox());
			self::registerBlock(new SignPost());
			self::registerBlock(new SilverGlazedTerracotta());
			self::registerBlock(new SkullBlock());
			self::registerBlock(new Slab());
			self::registerBlock(new SlimeBlock());
			self::registerBlock(new Snow());
			self::registerBlock(new SnowLayer());
			self::registerBlock(new SoulSand());
			self::registerBlock(new Sponge());
			self::registerBlock(new SpruceDoor());
			self::registerBlock(new SpruceWoodStairs());
			self::registerBlock(new StainedClay());
			self::registerBlock(new StickyPiston());
			self::registerBlock(new StillLava());
			self::registerBlock(new StillWater());
			self::registerBlock(new Stone());
			self::registerBlock(new StoneBrickStairs());
			self::registerBlock(new StoneBricks());
			self::registerBlock(new StoneButton());
			self::registerBlock(new StonePressurePlate());
			self::registerBlock(new StoneWall());
			self::registerBlock(new Stonecutter());
			self::registerBlock(new Sugarcane());
			self::registerBlock(new TNT());
			self::registerBlock(new TallGrass());
			self::registerBlock(new Torch());
			self::registerBlock(new Trapdoor());
			self::registerBlock(new TrappedChest());
			self::registerBlock(new Tripwire());
			self::registerBlock(new TripwireHook());
			self::registerBlock(new UnpoweredRepeater());
			self::registerBlock(new Vine());
			self::registerBlock(new WallSign());
			self::registerBlock(new Water());
			self::registerBlock(new WaterLily());
			self::registerBlock(new Wheat());
			self::registerBlock(new WhiteGlazedTerracotta());
			self::registerBlock(new Wood());
			self::registerBlock(new Wood2());
			self::registerBlock(new WoodDoor());
			self::registerBlock(new WoodSlab());
			self::registerBlock(new WoodStairs());
			self::registerBlock(new WoodenButton());
			self::registerBlock(new WoodenPressurePlate());
			self::registerBlock(new Wool());
			self::registerBlock(new Workbench());
			self::registerBlock(new YellowGlazedTerracotta());
		}
	}

	public static function registerBlock(Block $block, bool $override = false){
		$id = $block->getId();

		if(self::$list[$id] !== null and !(self::$list[$id] instanceof UnknownBlock) and !$override){
			throw new \RuntimeException("Trying to overwrite an already registered block");
		}

		self::$list[$id] = clone $block;

		for($meta = 0; $meta < 16; ++$meta){
			$variant = clone $block;
			$variant->setDamage($meta);
			self::$fullList[($id << 4) | $meta] = $variant;
		}

		self::$solid[$id] = $block->isSolid();
		self::$transparent[$id] = $block->isTransparent();
		self::$hardness[$id] = $block->getHardness();
		self::$light[$id] = $block->getLightLevel();
		self::$lightFilter[$id] = $block->getLightFilter() + 1; //opacity plus 1 standard light filter
		self::$diffusesSkyLight[$id] = $block->diffusesSkyLight();
		self::$blastResistance[$id] = $block->getResistance();
		self::$hasEntityCollision[$id] = $block->hasEntityCollision();
	}

	public static function isInit() : bool{
		return self::$fullList !== null;
	}

	/**
	 * @param int      $id
	 * @param int      $meta
	 * @param Position $pos
	 *
	 * @return Block
	 */
	 public static function get(int $id, int $meta = 0, Position $pos = null): Block{
		 if($id > 0xff){
 			trigger_error("BlockID cannot be higher than 255, defaulting to 0", E_USER_NOTICE);
 			$id = 0;
 		}

 		try{
 			$block = self::$fullList[($id << 4) | $meta];
 			if($block !== null){
 				$block = clone $block;
 			}else{
 				$block = new UnknownBlock($id, $meta);
 			}
 		}catch(\RuntimeException $e){
 			//TODO: this probably should return null (out of bounds IDs may cause unexpected behaviour)
 			$block = new UnknownBlock($id, $meta);
 		}

 		if($pos !== null){
 			$block->x = $pos->x;
 			$block->y = $pos->y;
 			$block->z = $pos->z;
 			$block->level = $pos->level;
 		}

 		return $block;
 	}

	/**
	 * @param int $id
	 * @param int $meta
	 */
	public function __construct($id, $meta = 0){
		$this->id = (int) $id;
		$this->meta = (int) $meta;
	}

	/**
	 * Places the Block, using block space and block target, and side. Returns if the block has been placed.
	 *
	 * @param Item   $item
	 * @param Block  $block
	 * @param Block  $target
	 * @param int    $face
	 * @param float  $fx
	 * @param float  $fy
	 * @param float  $fz
	 * @param Player $player = null
	 *
	 * @return bool
	 */
	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		return $this->getLevel()->setBlock($this, $this, true, true);
	}

	/**
	 * Returns if the item can be broken with an specific Item
	 *
	 * @param Item $item
	 *
	 * @return bool
	 */
	public function isBreakable(Item  $item): bool{
		return true;
	}

	/**
	 * Do the actions needed so the block is broken with the Item
	 *
	 * @param Item $item
	 *
	 * @return mixed
	 */
	public function onBreak(Item $item = null){
		return $this->getLevel()->setBlock($this, new Air(), true, true);
	}

	/**
	 * Fires a block update on the Block
	 *
	 * @param int $type
	 *
	 * @return bool|int
	 */
	public function onUpdate($type){
		return false;
	}

	/**
	 * Do actions when activated by Item. Returns if it has done anything
	 *
	 * @param Item   $item
	 * @param Player $player
	 *
	 * @return bool
	 */
	public function onActivate(Item $item, Player $player = null){
		return false;
	}

	/**
	 * @return float
	 */
	public function getHardness(): float{
		return 10;
	}

	/**
	 * @return float
	 */
	public function getResistance(): float{
		return $this->getBlastResistance();
	}

	/**
	 * Returns the block's resistance to explosions. Usually 5x hardness.
	 * @return float
	 */
	public function getBlastResistance() : float{
		return $this->getHardness() * 5;
	}

	/**
	 * @return int
	 */
	public function getBurnChance() : int{
		return 0;
	}

	/**
	 * @return int
	 */
	public function getBurnAbility() : int{
		return 0;
	}

	public function isTopFacingSurfaceSolid(){
		if($this->isSolid()){
			return true;
		}else{
			if($this instanceof Stair and ($this->getDamage() &4) == 4){
				return true;
			}elseif($this instanceof Slab and ($this->getDamage() & 8) == 8){
				return true;
			}elseif($this instanceof SnowLayer and ($this->getDamage() & 7) == 7){
				return true;
			}
		}
		return false;
	}

	public function canNeighborBurn(){
		for($face = 0; $face < 5; $face++){
			if($this->getSide($face)->getBurnChance() > 0){
				return true;
			}
		}
		return false;
	}

	public function isLightedByAround(){

	}

	public function lightAround(){

	}

	public function turnAroundOff(){

	}

	public function turnOn(){

	}

	public function turnOff(){

	}

	public function getToolType(): int{
    return Tool::TYPE_NONE;
  }

    /**
     * Returns the level of tool required to harvest this block (for normal blocks). When the tool type matches the
     * block's required tool type, the tool must have a harvest level greater than or equal to this value to be able to
     * successfully harvest the block.
     *
     * If the block requires a specific minimum tier of tiered tool, the minimum tier required should be returned.
     * Otherwise, 1 should be returned if a tool is required, 0 if not.
     *
     * @see Item::getBlockToolHarvestLevel()
     */
    public function getToolHarvestLevel() : int{
      return 0;
    }

    /**
     * Returns whether the specified item is the proper tool to use for breaking this block. This checks tool type and
     * harvest level requirement.
     *
     * In most cases this is also used to determine whether block drops should be created or not, except in some
     * special cases such as vines.
     */
    public function isCompatibleWithTool(Item $tool) : bool{
      if($this->getHardness() < 0){
        return false;
      }

      $toolType = $this->getToolType();
      $harvestLevel = $this->getToolHarvestLevel();
      return $toolType === Tool::TYPE_NONE or $harvestLevel === 0 or (($toolType & $tool->getBlockToolType()) !== 0 and $tool->getBlockToolHarvestLevel() >= $harvestLevel);
    }

		public function getBreakTime(Item $item) : float{
      $base = $this->getHardness();
      if($this->isCompatibleWithTool($item)){
          $base *= 1.5;
      }else{
          $base *= 5;
      }

      $efficiency = $item->getMiningEfficiency($this);
      if($efficiency <= 0){
          throw new \InvalidArgumentException(get_class($item) . " has invalid mining efficiency: expected >= 0, got $efficiency");
      }

      $base /= $efficiency;

      return $base;
    }

		public function onLanded(Entity $entity) : void{
			$ev = new EntityBlockBounceEvent($entity, $this, $this->getBounceMotionMultiplier(), $this->getBounceFallDistanceMultiplier());
			if($entity->isSneaking()){
				$ev->setCancelled();
			}

			Server::getInstance()->getPluginManager()->callEvent($ev);

			if($ev->isCancelled()){
				return;
			}

			$entity->motionY = $entity->fallDistance / 5;
			$entity->fallDistance *= $ev->getFallDistanceMultiplier();
		}

		public function getBounceMotionMultiplier() : float{
			return 0.0;
		}

		public function getBounceFallDistanceMultiplier() : float{
			return 1.0;
		}

	/**
	 * @return float
	 */
	public function getFrictionFactor(){
		return 0.6;
	}

	/**
	 * @return int 0-15
	 */
	public function getLightLevel(){
		return 0;
	}

	/**
	 * Returns the amount of light this block will filter out when light passes through this block.
	 * This value is used in light spread calculation.
	 *
	 * @return int 0-15
	 */
	public function getLightFilter() : int{
		return 15;
	}

	/**
	 * Returns whether this block will diffuse sky light passing through it vertically.
	 * Diffusion means that full-strength sky light passing through this block will not be reduced, but will start being filtered below the block.
	 * Examples of this behaviour include leaves and cobwebs.
	 *
	 * Light-diffusing blocks are included by the heightmap.
	 *
	 * @return bool
	 */
	public function diffusesSkyLight() : bool{
		return false;
	}

	/**
	 * AKA: Block->isPlaceable
	 *
	 * @return bool
	 */
	public function canBePlaced(): bool{
		return true;
	}

	public function isPlaceable(){
		return $this->canBePlaced();
	}

	/**
	 * AKA: Block->canBeReplaced()
	 *
	 * @return bool
	 */
	public function canBeReplaced(): bool{
		return false;
	}

	public function canBePlacedAt(Block $blockReplace, Vector3 $clickVector, int $face, bool $isClickedBlock) : bool{
		return $blockReplace->canBeReplaced();
	}

	/**
	 * @return bool
	 */
	public function isTransparent(): bool{
		return false;
	}

	public function isSolid(){
		return true;
	}

	/**
	 * AKA: Block->isFlowable
	 *
	 * @return bool
	 */
	public function canBeFlowedInto(): bool{
		return false;
	}

	public function activate(){
		return false;
	}

	public function deactivate(){
		return false;
	}

	public function isActivated(Block $from = null){
		return false;
	}

	public function hasEntityCollision(){
		return false;
	}

	public function canPassThrough(): bool{
		return false;
	}

	public function canClimb() : bool{
		return false;
	}

	/**
	 * @return string
	 */
	public function getName(): string{
		return "Unknown";
	}

	/**
	 * @return int
	 */
	final public function getId(){
		return $this->id;
	}

	public function addVelocityToEntity(Entity $entity, Vector3 $vector){

	}

	/**
	 * @return int
	 */
	final public function getDamage(){
		return $this->meta;
	}

	/**
	 * @param int $meta
	 */
	final public function setDamage($meta){
		$this->meta = $meta & 0x0f;
	}

	/**
	 * Bitmask to use to remove superfluous information from block meta when getting its item form or name.
	 * This defaults to -1 (don't remove any data). Used to remove rotation data and bitflags from block drops.
	 *
	 * If your block should not have any meta value when it's dropped as an item, override this to return 0 in
	 * descendent classes.
	 *
	 * @return int
	 */
	public function getVariantBitmask() : int{
		return -1;
	}

	/**
	 * Returns the block meta, stripped of non-variant flags.
	 * @return int
	 */
	public function getVariant() : int{
		return $this->meta & $this->getVariantBitmask();
	}

	/**
	 * Sets the block position to a new Position object
	 *
	 * @param Position $v
	 */
	final public function position(Position $v){
		$this->x = (int) $v->x;
		$this->y = (int) $v->y;
		$this->z = (int) $v->z;
		$this->level = $v->level;
		$this->boundingBox = null;
		$this->collisionBoxes = null;
	}

	/**
	 * Returns an array of Item objects to be dropped
	 *
	 * @param Item $item
	 *
	 * @return array
	 */
	public function getDrops(Item $item = null) : array{
		return [
			Item::get($this->getId(), $this->getVariant(), 1)
		];
	}

	/**
	 * Returns the seconds that this block takes to be broken using an specific Item
	 *
	 * @param Item $item
	 *
	 * @return float
	 */
	/*public function getBreakTime(Item $item){
		$base = $this->getHardness() * 1.5;
		if($this->canBeBrokenWith($item)){
			if($this->getToolType() === Tool::TYPE_SHEARS and $item->isShears()){
				$base /= 15;
			}elseif(
				($this->getToolType() === Tool::TYPE_PICKAXE and ($tier = $item->isPickaxe()) !== false) or
				($this->getToolType() === Tool::TYPE_AXE and ($tier = $item->isAxe()) !== false) or
				($this->getToolType() === Tool::TYPE_SHOVEL and ($tier = $item->isShovel()) !== false)
			){
				switch($tier){
					case Tool::TIER_WOODEN:
						$base /= 2;
						break;
					case Tool::TIER_STONE:
						$base /= 4;
						break;
					case Tool::TIER_IRON:
						$base /= 6;
						break;
					case Tool::TIER_DIAMOND:
						$base /= 8;
						break;
					case Tool::TIER_GOLD:
						$base /= 12;
						break;
				}
			}
		}else{
			$base *= 3.33;
		}

		if($item->isSword()){
			$base /= 1.5;
		}

		return $base;
	}*/

	public function canBeBrokenWith(Item $item){
		return $this->getHardness() !== -1;
	}

	/**
	 * Returns the Block on the side $side, works like Vector3::side()
	 *
	 * @param int $side
	 * @param int $step
	 *
	 * @return Block
	 */
	public function getSide($side, $step = 1){
		if($this->isValid()){
			return $this->getLevel()->getBlock(Vector3::getSide($side, $step));
		}

		return Block::get(Item::AIR, 0, Position::fromObject(Vector3::getSide($side, $step)));
	}

	/**
	 * Returns the 4 blocks on the horizontal axes around the block (north, south, east, west)
	 *
	 * @return Block[]
	 */
	public function getHorizontalSides() : array{
		return [
			$this->getSide(Vector3::SIDE_NORTH),
			$this->getSide(Vector3::SIDE_SOUTH),
			$this->getSide(Vector3::SIDE_WEST),
			$this->getSide(Vector3::SIDE_EAST)
		];
	}

	/**
	 * Returns the six blocks around this block.
	 *
	 * @return Block[]
	 */
	public function getAllSides() : array{
		return array_merge(
			[
				$this->getSide(Vector3::SIDE_DOWN),
				$this->getSide(Vector3::SIDE_UP)
			],
			$this->getHorizontalSides()
		);
	}

	/**
	 * Returns a list of blocks that this block is part of. In most cases, only contains the block itself, but in cases
	 * such as double plants, beds and doors, will contain both halves.
	 *
	 * @return Block[]
	 */
	public function getAffectedBlocks() : array{
		return [$this];
	}

	/**
	 * @return string
	 */
	public function __toString(){
		return "Block[" . $this->getName() . "] (" . $this->getId() . ":" . $this->getDamage() . ")";
	}

	/**
	 * Checks for collision against an AxisAlignedBB
	 *
	 * @param AxisAlignedBB $bb
	 *
	 * @return bool
	 */
	public function collidesWithBB(AxisAlignedBB $bb){
		foreach($this->getCollisionBoxes() as $bb2){
			if($bb->intersectsWith($bb2)){
				return true;
			}
		}

		return false;
	}

	/**
	 * @param Entity $entity
	 */
	public function onEntityCollide(Entity $entity){

	}

	/**
	 * @return AxisAlignedBB[]
	 */
	public function getCollisionBoxes() : array{
		if($this->collisionBoxes === null){
			$this->collisionBoxes = $this->recalculateCollisionBoxes();
		}

		return $this->collisionBoxes;
	}

	/**
	 * @return AxisAlignedBB[]
	 */
	protected function recalculateCollisionBoxes() : array{
		if(($bb = $this->recalculateBoundingBox()) !== null){
			return [$bb];
		}

		return [];
	}

	/**
	 * @return AxisAlignedBB
	 */
	public function getBoundingBox(){
		if($this->boundingBox === null){
			$this->boundingBox = $this->recalculateBoundingBox();
		}
		return $this->boundingBox;
	}

	/**
	 * @return AxisAlignedBB
	 */
	protected function recalculateBoundingBox(){
		return new AxisAlignedBB(
			$this->x,
			$this->y,
			$this->z,
			$this->x + 1,
			$this->y + 1,
			$this->z + 1
		);
	}

	/**
	 * Clears any cached precomputed objects, such as bounding boxes. This is called on block neighbour update and when
	 * the block is set into the world to remove any outdated precomputed things such as AABBs and force recalculation.
	 */
	public function clearCaches() : void{
		$this->boundingBox = null;
		$this->collisionBoxes = null;
	}

	/**
	 * @param Vector3 $pos1
	 * @param Vector3 $pos2
	 *
	 * @return RayTraceResult|null
	 */
	public function calculateIntercept(Vector3 $pos1, Vector3 $pos2) : ?RayTraceResult{
		$bbs = $this->getCollisionBoxes();
		if(count($bbs) === 0){
			return null;
		}

		/** @var RayTraceResult|null $currentHit */
		$currentHit = null;
		/** @var int|float $currentDistance */
		$currentDistance = PHP_INT_MAX;

		foreach($bbs as $bb){
			$nextHit = $bb->calculateIntercept($pos1, $pos2);
			if($nextHit === null){
				continue;
			}

			$nextDistance = $nextHit->hitVector->distanceSquared($pos1);
			if($nextDistance < $currentDistance){
				$currentHit = $nextHit;
				$currentDistance = $nextDistance;
			}
		}

		return $currentHit;
	}

	public function setMetadata(string $metadataKey, MetadataValue $newMetadataValue){
		if($this->getLevel() instanceof Level){
			$this->getLevel()->getBlockMetadata()->setMetadata($this, $metadataKey, $newMetadataValue);
		}
	}

	public function getMetadata(string $metadataKey){
		if($this->getLevel() instanceof Level){
			return $this->getLevel()->getBlockMetadata()->getMetadata($this, $metadataKey);
		}

		return null;
	}

	public function hasMetadata(string $metadataKey) : bool{
		if($this->getLevel() instanceof Level){
			return $this->getLevel()->getBlockMetadata()->hasMetadata($this, $metadataKey);
		}

		return false;
	}

	public function removeMetadata(string $metadataKey, Plugin $owningPlugin){
		if($this->getLevel() instanceof Level){
			$this->getLevel()->getBlockMetadata()->removeMetadata($this, $metadataKey, $owningPlugin);
		}
	}
}
