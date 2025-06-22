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
 * Implementation of MCPE-style chunks with subchunks with XZY ordering.
 */

namespace pocketmine\level\format;

use pocketmine\block\Block;
use pocketmine\block\BlockIds;
use pocketmine\entity\EntityIds;
use pocketmine\item\Item;
use pocketmine\entity\Entity;
use pocketmine\entity\XPOrb;
use pocketmine\level\Location;
use pocketmine\level\Position;
use pocketmine\math\Vector3;
use pocketmine\level\format\io\ChunkException;
use pocketmine\level\Level;
use pocketmine\item\enchantment\{Enchantment, EnchantmentLevelTable};
use pocketmine\level\NetherPortal;
use pocketmine\nbt\BigEndianNBTStream;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\{ByteTag, CompoundTag, FloatTag, IntTag, StringTag, ListTag};
use pocketmine\network\mcpe\protocol\FullChunkDataPacket;
use pocketmine\Player;
use pocketmine\Server;
use pocketmine\tile\Spawnable;
use pocketmine\tile\Tile;
use pocketmine\utils\BinaryStream;
use SplFixedArray;
use function array_fill;
use function array_filter;
use function array_values;
use function assert;
use function chr;
use function count;
use function ord;
use function pack;
use function str_repeat;
use function strlen;
use function unpack;

class Chunk{

		public const MAX_SUBCHUNKS = 16;

		/** @var int */
		protected $x;
		/** @var int */
		protected $z;

		/** @var bool */
		protected $hasChanged = false;

		/** @var bool */
		protected $isInit = false;

		/** @var bool */
		protected $lightPopulated = false;
		/** @var bool */
		protected $terrainGenerated = false;
		/** @var bool */
		protected $terrainPopulated = false;

		/** @var int */
		protected $height = Chunk::MAX_SUBCHUNKS;

		protected SplFixedArray $subChunks;

		/** @var EmptySubChunk */
		protected $emptySubChunk;

		/** @var Tile[] */
		protected array $tiles = [];
		/** @var Tile[] */
		protected array $tileList = [];

		/** @var Entity[] */
		protected array $entities = [];

		public array $possibleItemFrames = [];

		protected $heightMap;

		protected string $biomeIds;

		protected array $extraData = [];

		public bool $nbtSaved = false;

		/** @var CompoundTag[] */
		public array $NBTtiles = [];

		/** @var CompoundTag[] */
		public array $NBTentities = [];

		public array $netherPortals = [];

		/**
		 * @param SubChunkInterface[] $subChunks
		 * @param CompoundTag[]			 $entities
		 * @param CompoundTag[]			 $tiles
		 * @param int[]							 $heightMap
		 * @phpstan-param list<int> $heightMap
		 */
		public function __construct(int $chunkX, int $chunkZ, array $subChunks = [], array $entities = [], array $tiles = [], string $biomeIds = "", array $heightMap = [], array $extraData = []){
				$this->x = $chunkX;
				$this->z = $chunkZ;

				$this->extraData = $extraData;

				$this->height = Chunk::MAX_SUBCHUNKS; //TODO: add a way of changing this

				$this->subChunks = new SplFixedArray($this->height);
				$this->emptySubChunk = EmptySubChunk::getInstance();

				foreach($this->subChunks as $y => $null){
					$this->subChunks[$y] = $subChunks[$y] ?? $this->emptySubChunk;
				}

				if(count($heightMap) === 256){
						$this->heightMap = \SplFixedArray::fromArray($heightMap);
				}else{
						assert(count($heightMap) === 0, "Wrong HeightMap value count, expected 256, got " . count($heightMap));
						$val = ($this->height * 16);
						$this->heightMap = \SplFixedArray::fromArray(array_fill(0, 256, $val));
				}

				if(strlen($biomeIds) === 256){
						$this->biomeIds = $biomeIds;
				}else{
						assert(strlen($biomeIds) === 0, "Wrong BiomeIds value count, expected 256, got " . strlen($biomeIds));
						$this->biomeIds = str_repeat("\x00", 256);
				}

				$this->NBTtiles = $tiles;
				$this->NBTentities = $entities;
		}

		/**
		 * @return int
		 */
		public function getX() : int{
				return $this->x;
		}

		/**
		 * @return int
		 */
		public function getZ() : int{
				return $this->z;
		}

		public function setX(int $x){
				$this->x = $x;
		}

		/**
		 * @param int $z
		 */
		public function setZ(int $z){
				$this->z = $z;
		}

		/**
		 * Returns the chunk height in count of subchunks.
		 *
		 * @return int
		 */
		public function getHeight() : int{
				return $this->height;
		}

		/**
		 * Returns a bitmap of block ID and meta at the specified chunk block coordinates
		 *
		 * @param int $x 0-15
		 * @param int $y
		 * @param int $z 0-15
		 *
		 * @return int bitmap, (id << 4) | meta
		 */
		public function getFullBlock(int $x, int $y, int $z) : int{
				return $this->getSubChunk($y >> 4)->getFullBlock($x, $y & 0x0f, $z);
		}

		/**
		 * Sets block ID and meta in one call at the specified chunk block coordinates
		 *
		 * @param int			$x 0-15
		 * @param int			$y
		 * @param int			$z 0-15
		 * @param int|null $blockId 0-255 if null, does not change
		 * @param int|null $meta 0-15 if null, does not change
		 *
		 * @return bool
		 */
		public function setBlock(int $x, int $y, int $z, $blockId = null, $meta = null) : bool{
				if($this->getSubChunk($y >> 4, true)->setBlock($x, $y & 0x0f, $z, $blockId !== null ? ($blockId & 0xff) : null, $meta !== null ? ($meta & 0x0f) : null)){
						$this->hasChanged = true;
						return true;
				}
				return false;
		}

		/**
		 * Returns the block ID at the specified chunk block coordinates
		 *
		 * @param int $x 0-15
		 * @param int $y
		 * @param int $z 0-15
		 *
		 * @return int 0-255
		 */
		public function getBlockId(int $x, int $y, int $z) : int{
				return $this->getSubChunk($y >> 4)->getBlockId($x, $y & 0x0f, $z);
		}

		/**
		 * Sets the block ID at the specified chunk block coordinates
		 *
		 * @param int $x 0-15
		 * @param int $y
		 * @param int $z 0-15
		 * @param int $id 0-255
		 */
		public function setBlockId(int $x, int $y, int $z, int $id){
				if($this->getSubChunk($y >> 4, true)->setBlockId($x, $y & 0x0f, $z, $id)){
						$this->hasChanged = true;
				}
		}

		/**
		 * Returns the block meta value at the specified chunk block coordinates
		 *
		 * @param int $x 0-15
		 * @param int $y
		 * @param int $z 0-15
		 *
		 * @return int 0-15
		 */
		public function getBlockData(int $x, int $y, int $z) : int{
				return $this->getSubChunk($y >> 4)->getBlockData($x, $y & 0x0f, $z);
		}

		/**
		 * Sets the block meta value at the specified chunk block coordinates
		 *
		 * @param int $x 0-15
		 * @param int $y
		 * @param int $z 0-15
		 * @param int $data 0-15
		 */
		public function setBlockData(int $x, int $y, int $z, int $data){
				if($this->getSubChunk($y >> 4, true)->setBlockData($x, $y & 0x0f, $z, $data)){
						$this->hasChanged = true;
				}
		}

		/**
		 * Returns the raw block extra data value at the specified chunk block coordinates, or 0 if no data exists
		 *
		 * @param int $x 0-15
		 * @param int $y
		 * @param int $z 0-15
		 *
		 * @return int bitmap, (meta << 8) | id
		 */
		public function getBlockExtraData(int $x, int $y, int $z) : int{
				return $this->extraData[Chunk::chunkBlockHash($x, $y, $z)] ?? 0;
		}

		/**
		 * Sets the raw block extra data value at the specified chunk block coordinates
		 *
		 * @param int $x 0-15
		 * @param int $y
		 * @param int $z 0-15
		 * @param int $data bitmap, (meta << 8) | id
		 */
		public function setBlockExtraData(int $x, int $y, int $z, int $data){
				if($data === 0){
						unset($this->extraData[Chunk::chunkBlockHash($x, $y, $z)]);
				}else{
						$this->extraData[Chunk::chunkBlockHash($x, $y, $z)] = $data;
				}

				$this->hasChanged = true;
		}

		/**
		 * Returns the sky light level at the specified chunk block coordinates
		 *
		 * @param int $x 0-15
		 * @param int $y
		 * @param int $z 0-15
		 *
		 * @return int 0-15
		 */
		public function getBlockSkyLight(int $x, int $y, int $z) : int{
				return $this->getSubChunk($y >> 4)->getBlockSkyLight($x, $y & 0x0f, $z);
		}

		/**
		 * Sets the sky light level at the specified chunk block coordinates
		 *
		 * @param int $x 0-15
		 * @param int $y
		 * @param int $z 0-15
		 * @param int $level 0-15
		 */
		public function setBlockSkyLight(int $x, int $y, int $z, int $level){
				if($this->getSubChunk($y >> 4, true)->setBlockSkyLight($x, $y & 0x0f, $z, $level)){
						$this->hasChanged = true;
				}
		}

		/**
		 * @param int $level
		 */
		public function setAllBlockSkyLight(int $level){
				$char = chr(($level & 0x0f) | ($level << 4));
				$data = str_repeat($char, 2048);
				for($y = $this->getHighestSubChunkIndex(); $y >= 0; --$y){
						$this->getSubChunk($y, true)->setBlockSkyLightArray($data);
				}
		}

		/**
		 * Returns the block light level at the specified chunk block coordinates
		 *
		 * @param int $x 0-15
		 * @param int $y 0-15
		 * @param int $z 0-15
		 *
		 * @return int 0-15
		 */
		public function getBlockLight(int $x, int $y, int $z) : int{
				return $this->getSubChunk($y >> 4)->getBlockLight($x, $y & 0x0f, $z);
		}

		/**
		 * Sets the block light level at the specified chunk block coordinates
		 *
		 * @param int $x 0-15
		 * @param int $y 0-15
		 * @param int $z 0-15
		 * @param int $level 0-15
		 */
		public function setBlockLight(int $x, int $y, int $z, int $level){
				if($this->getSubChunk($y >> 4, true)->setBlockLight($x, $y & 0x0f, $z, $level)){
						$this->hasChanged = true;
				}
		}

		/**
		 * @param int $level
		 */
		public function setAllBlockLight(int $level){
				$char = chr(($level & 0x0f) | ($level << 4));
				$data = str_repeat($char, 2048);
				for($y = $this->getHighestSubChunkIndex(); $y >= 0; --$y){
						$this->getSubChunk($y, true)->setBlockLightArray($data);
				}
		}

		/**
		 * Returns the Y coordinate of the highest non-air block at the specified X/Z chunk block coordinates
		 *
		 * @param int	$x 0-15
		 * @param int	$z 0-15
		 *
		 * @return int 0-255, or -1 if there are no blocks in the column
		 */
		public function getHighestBlockAt(int $x, int $z) : int{
				$index = $this->getHighestSubChunkIndex();
				if($index === -1){
						return -1;
				}

				for($y = $index; $y >= 0; --$y){
						$height = $this->getSubChunk($y)->getHighestBlockAt($x, $z) | ($y << 4);
						if($height !== -1){
								return $height;
						}
				}

				return -1;
		}

		public function getMaxY() : int{
				return ($this->getHighestSubChunkIndex() << 4) | 0x0f;
		}

		/**
		 * Returns the heightmap value at the specified X/Z chunk block coordinates
		 *
		 * @param int $x 0-15
		 * @param int $z 0-15
		 *
		 * @return int
		 */
		public function getHeightMap(int $x, int $z) : int{
				return $this->heightMap[($z << 4) | $x];
		}

		/**
		 * Returns the heightmap value at the specified X/Z chunk block coordinates
		 * @param int $x 0-15
		 * @param int $z 0-15
		 * @param int $value
		 */
		public function setHeightMap(int $x, int $z, int $value){
				$this->heightMap[($z << 4) | $x] = $value;
		}

		/**
		 * Recalculates the heightmap for the whole chunk.
		 *
		 * @return void
		 */
		public function recalculateHeightMap(){
				for($z = 0; $z < 16; ++$z){
						for($x = 0; $x < 16; ++$x){
								$this->recalculateHeightMapColumn($x, $z);
						}
				}
		}

		/**
		 * Recalculates the heightmap for the block column at the specified X/Z chunk coordinates
		 *
		 * @param int $x 0-15
		 * @param int $z 0-15
		 *
		 * @return int New calculated heightmap value (0-256 inclusive)
		 */
		public function recalculateHeightMapColumn(int $x, int $z) : int{
				$y = $this->getHighestBlockAt($x, $z);
				for(; $y >= 0; --$y){
						if(Block::$lightFilter[$id = $this->getBlockId($x, $y, $z)] > 1 or Block::$diffusesSkyLight[$id]){
								break;
						}
				}
				$this->setHeightMap($x, $z, $y + 1);
				return $y + 1;
		}

		/**
		 * Performs basic sky light population on the chunk.
		 * This does not cater for adjacent sky light, this performs direct sky light population only. This may cause some strange visual artifacts
		 * if the chunk is light-populated after being terrain-populated.
		 *
		 * TODO: fast adjacent light spread
		 *
		 * @return void
		 */
		 public function populateSkyLight(){
			 $this->setAllBlockSkyLight(15);
		 }

		/**
		 * Returns the biome ID at the specified X/Z chunk block coordinates
		 *
		 * @param int $x 0-15
		 * @param int $z 0-15
		 *
		 * @return int 0-255
		 */
		public function getBiomeId(int $x, int $z) : int{
				return ord($this->biomeIds[($z << 4) | $x]);
		}

		/**
		 * Sets the biome ID at the specified X/Z chunk block coordinates
		 *
		 * @param int $x 0-15
		 * @param int $z 0-15
		 * @param int $biomeId 0-255
		 */
		public function setBiomeId(int $x, int $z, int $biomeId){
				$this->hasChanged = true;
				$this->biomeIds[($z << 4) | $x] = chr($biomeId & 0xff);
		}

		/**
		 * Returns a column of block IDs from bottom to top at the specified X/Z chunk block coordinates.
		 * @param int $x 0-15
		 * @param int $z 0-15
		 *
		 * @return string
		 */
		public function getBlockIdColumn(int $x, int $z) : string{
				$result = "";
				foreach($this->subChunks as $subChunk){
						$result .= $subChunk->getBlockIdColumn($x, $z);
				}
				return $result;
		}

		/**
		 * Returns a column of block meta values from bottom to top at the specified X/Z chunk block coordinates.
		 * @param int $x 0-15
		 * @param int $z 0-15
		 *
		 * @return string
		 */
		public function getBlockDataColumn(int $x, int $z) : string{
				$result = "";
				foreach($this->subChunks as $subChunk){
						$result .= $subChunk->getBlockDataColumn($x, $z);
				}
				return $result;
		}

		/**
		 * Returns a column of sky light values from bottom to top at the specified X/Z chunk block coordinates.
		 * @param int $x 0-15
		 * @param int $z 0-15
		 *
		 * @return string
		 */
		public function getBlockSkyLightColumn(int $x, int $z) : string{
				$result = "";
				foreach($this->subChunks as $subChunk){
						$result .= $subChunk->getSkyLightColumn($x, $z);
				}
				return $result;
		}

		/**
		 * Returns a column of block light values from bottom to top at the specified X/Z chunk block coordinates.
		 * @param int $x 0-15
		 * @param int $z 0-15
		 *
		 * @return string
		 */
		public function getBlockLightColumn(int $x, int $z) : string{
				$result = "";
				foreach($this->subChunks as $subChunk){
						$result .= $subChunk->getBlockLightColumn($x, $z);
				}
				return $result;
		}

		/**
		 * @return bool
		 */
		public function isLightPopulated() : bool{
				return $this->lightPopulated;
		}

		/**
		 * @return void
		 */
		public function setLightPopulated(bool $value = true){
				$this->lightPopulated = $value;
				$this->hasChanged = true;
		}

		public function isPopulated() : bool{
				return $this->terrainPopulated;
		}

		/**
		 * @return void
		 */
		public function setPopulated(bool $value = true){
				$this->terrainPopulated = $value;
				$this->hasChanged = true;
		}

		public function isGenerated() : bool{
				return $this->terrainGenerated;
		}

		/**
		 * @return void
		 */
		public function setGenerated(bool $value = true){
				$this->terrainGenerated = $value;
				$this->hasChanged = true;
		}

		/**
		 * @param Entity $entity
		 */
		public function addEntity(Entity $entity){
			if($entity->isClosed()){
						throw new \InvalidArgumentException("Attempted to add a garbage closed Entity to a chunk");
				}
				$this->entities[$entity->getId()] = $entity;
				if(!($entity instanceof Player) and $this->isInit){
						$this->hasChanged = true;
				}
		}

		/**
		 * @param Entity $entity
		 */
		public function removeEntity(Entity $entity){
				unset($this->entities[$entity->getId()]);
				if(!($entity instanceof Player) and $this->isInit){
						$this->hasChanged = true;
				}
		}

		/**
		 * @param Tile $tile
		 */
		public function addTile(Tile $tile){
			if($tile->isClosed()){
						throw new \InvalidArgumentException("Attempted to add a garbage closed Tile to a chunk");
				}
				$this->tiles[$tile->getId()] = $tile;
				if(isset($this->tileList[$index = (($tile->x & 0x0f) << 12) | (($tile->z & 0x0f) << 8) | ($tile->y & 0xff)]) and $this->tileList[$index] !== $tile){
						$this->tileList[$index]->close();
				}
				$this->tileList[$index] = $tile;
				if($this->isInit){
						$this->hasChanged = true;
				}
		}

		/**
		 * @param Tile $tile
		 */
		public function removeTile(Tile $tile){
				unset($this->tiles[$tile->getId()]);
				unset($this->tileList[(($tile->x & 0x0f) << 12) | (($tile->z & 0x0f) << 8) | ($tile->y & 0xff)]);
				if($this->isInit){
						$this->hasChanged = true;
				}
		}

		/**
		 * Returns an array of entities currently using this chunk.
		 *
		 * @return Entity[]
		 */
		public function getEntities() : array{
				return $this->entities;
		}

		/**
		 * @return Entity[]
		 */
		public function getSavableEntities() : array{
			$entities = array_filter($this->entities, function(Entity $entity) : bool{ return $entity->canSaveWithChunk() and !$entity->isClosed(); });
			if(count($this->netherPortals) > 0){
				$entities = array_merge($entities, $this->netherPortals);
			}
			return $entities;
		}

		/**
		 * @return Tile[]
		 */
		public function getTiles() : array{
			return $this->tiles;
		}

		/**
		 * Called when the chunk is unloaded, closing entities and tiles.
		 */
		public function onUnload() : void{
				foreach($this->getEntities() as $entity){
						if($entity instanceof Player){
								continue;
						}
						$entity->close();
				}

				foreach($this->getTiles() as $tile){
						$tile->close();
				}
		}

		/**
		 * Returns the tile at the specified chunk block coordinates, or null if no tile exists.
		 *
		 * @param int $x 0-15
		 * @param int $y
		 * @param int $z 0-15
		 *
		 * @return Tile|null
		 */
		public function getTile(int $x, int $y, int $z){
				$index = ($x << 12) | ($z << 8) | $y;
				return $this->tileList[$index] ?? null;
		}

		/**
		 * Unloads the chunk, closing entities and tiles.
		 */
		public function unload() : void{
				foreach($this->getEntities() as $entity){
						if($entity instanceof Player){
								continue;
						}
						$entity->close();
				}

				foreach($this->getTiles() as $tile){
						$tile->close();
				}
		}

		public function getNetherPortals(): array{
			return $this->netherPortals;
		}

		public function addNetherPortal(NetherPortal $portal): void{
			$this->netherPortals[$portal->getId()] = $portal;
		}

		public function removeNetherPortal(NetherPortal $portal): void{
			unset($this->netherPortals[$portal->getId()]);
		}

		public function getPortalById(int $id): ?NetherPortal{
			return $this->netherPortals[$id] ?? null;
		}

		public function getEntityId($entityName): int|null {
			$entities = [
				"minecraft:chicken" => EntityIds::CHICKEN,
				"minecraft:cow" => EntityIds::COW,
				"minecraft:pig" => EntityIds::PIG,
				"minecraft:sheep" => EntityIds::SHEEP,
				"minecraft:wolf" => EntityIds::WOLF,
				"minecraft:villager" => EntityIds::VILLAGER,
				"minecraft:mooshroom" => EntityIds::MOOSHROOM,
				"minecraft:squid" => EntityIds::SQUID,
				"minecraft:rabbit" => EntityIds::RABBIT,
				"minecraft:bat" => EntityIds::BAT,
				"minecraft:iron_golem" => EntityIds::IRON_GOLEM,
				"minecraft:snow_golem" => EntityIds::SNOW_GOLEM,
				"minecraft:ocelot" => EntityIds::OCELOT,
				"minecraft:horse" => EntityIds::HORSE,
				"minecraft:donkey" => EntityIds::DONKEY,
				"minecraft:mule" => EntityIds::MULE,
				"minecraft:skeleton_horse" => EntityIds::SKELETON_HORSE,
				"minecraft:zombie_horse" => EntityIds::ZOMBIE_HORSE,
				"minecraft:polar_bear" => EntityIds::POLAR_BEAR,
				"minecraft:llama" => EntityIds::LLAMA,
				"minecraft:parrot" => EntityIds::PARROT,

				"minecraft:zombie" => EntityIds::ZOMBIE,
				"minecraft:creeper" => EntityIds::CREEPER,
				"minecraft:skeleton" => EntityIds::SKELETON,
				"minecraft:spider" => EntityIds::SPIDER,
				"minecraft:zombie_pigman" => EntityIds::ZOMBIE_PIGMAN,
				"minecraft:slime" => EntityIds::SLIME,
				"minecraft:enderman" => EntityIds::ENDERMAN,
				"minecraft:silverfish" => EntityIds::SILVERFISH,
				"minecraft:cave_spider" => EntityIds::CAVE_SPIDER,
				"minecraft:ghast" => EntityIds::GHAST,
				"minecraft:magma_cube" => EntityIds::MAGMA_CUBE,
				"minecraft:blaze" => EntityIds::BLAZE,
				"minecraft:zombie_villager" => EntityIds::ZOMBIE_VILLAGER,
				"minecraft:witch" => EntityIds::WITCH,
				"minecraft:stray" => EntityIds::STRAY,
				"minecraft:husk" => EntityIds::HUSK,
				"minecraft:wither_skeleton" => EntityIds::WITHER_SKELETON,
				"minecraft:guardian" => EntityIds::GUARDIAN,
				"minecraft:elder_guardian" => EntityIds::ELDER_GUARDIAN,
				"minecraft:npc" => EntityIds::NPC,
				"minecraft:wither" => EntityIds::WITHER,
				"minecraft:ender_dragon" => EntityIds::ENDER_DRAGON,
				"minecraft:shulker" => EntityIds::SHULKER,
				"minecraft:endermite" => EntityIds::ENDERMITE,
				"minecraft:learn_to_code_mascot" => EntityIds::LEARN_TO_CODE_MASCOT,
				"minecraft:vindicator" => EntityIds::VINDICATOR,

				"minecraft:armor_stand" => EntityIds::ARMOR_STAND,
				"minecraft:tripod_camera" => EntityIds::TRIPOD_CAMERA,
				"minecraft:player" => EntityIds::PLAYER,
				"minecraft:item" => EntityIds::ITEM,
				"minecraft:tnt" => EntityIds::TNT,
				"minecraft:falling_block" => EntityIds::FALLING_BLOCK,
				"minecraft:moving_block" => EntityIds::MOVING_BLOCK,
				"minecraft:xp_bottle" => EntityIds::XP_BOTTLE,
				"minecraft:xp_orb" => EntityIds::XP_ORB,
				"minecraft:eye_of_ender_signal" => EntityIds::EYE_OF_ENDER_SIGNAL,
				"minecraft:ender_crystal" => EntityIds::ENDER_CRYSTAL,
				"minecraft:fireworks_rocket" => EntityIds::FIREWORKS_ROCKET,

				"minecraft:shulker_bullet" => EntityIds::SHULKER_BULLET,
				"minecraft:fishing_hook" => EntityIds::FISHING_HOOK,
				"minecraft:chalkboard" => EntityIds::CHALKBOARD,
				"minecraft:dragon_fireball" => EntityIds::DRAGON_FIREBALL,
				"minecraft:arrow" => EntityIds::ARROW,
				"minecraft:snowball" => EntityIds::SNOWBALL,
				"minecraft:egg" => EntityIds::EGG,
				"minecraft:painting" => EntityIds::PAINTING,
				"minecraft:minecart" => EntityIds::MINECART,
				"minecraft:large_fireball" => EntityIds::LARGE_FIREBALL,
				"minecraft:splash_potion" => EntityIds::SPLASH_POTION,
				"minecraft:thrown_potion" => EntityIds::THROWN_POTION,
				"minecraft:ender_pearl" => EntityIds::ENDER_PEARL,
				"minecraft:leash_knot" => EntityIds::LEASH_KNOT,
				"minecraft:wither_skull" => EntityIds::WITHER_SKULL,
				"minecraft:boat" => EntityIds::BOAT,
				"minecraft:wither_skull_dangerous" => EntityIds::WITHER_SKULL_DANGEROUS,
				"minecraft:lightning_bolt" => EntityIds::LIGHTNING_BOLT,
				"minecraft:small_fireball" => EntityIds::SMALL_FIREBALL,
				"minecraft:area_effect_cloud" => EntityIds::AREA_EFFECT_CLOUD,
				"minecraft:hopper_minecart" => EntityIds::HOPPER_MINECART,
				"minecraft:tnt_minecart" => EntityIds::TNT_MINECART,
				"minecraft:chest_minecart" => EntityIds::CHEST_MINECART,

				"minecraft:command_block_minecart" => EntityIds::COMMAND_BLOCK_MINECART,
				"minecraft:lingering_potion" => EntityIds::LINGERING_POTION,
				"minecraft:llama_spit" => EntityIds::LLAMA_SPIT,
				"minecraft:evocation_fang" => EntityIds::EVOCATION_FANG,
				"minecraft:evocation_illager" => EntityIds::EVOCATION_ILLAGER,
				"minecraft:evoker" => EntityIds::EVOKER,
				"minecraft:vex" => EntityIds::VEX,
			];
	
			return $entities[$entityName] ?? null;
	  }
	
		public function getTileId($tileEntityName): string|null {
			$tileEntities = [
					"minecraft:brewing_stand" => Tile::BREWING_STAND,
					"minecraft:chest" => Tile::CHEST,
					"minecraft:day_light_detector" => Tile::DL_DETECTOR,
					"minecraft:enchant_table" => Tile::ENCHANT_TABLE,
					"minecraft:flower_pot" => Tile::FLOWER_POT,
					"minecraft:furnace" => Tile::FURNACE,
					"minecraft:mob_spawner" => Tile::MOB_SPAWNER,
					"minecraft:sign" => Tile::SIGN,
					"minecraft:skull" => Tile::SKULL,
					"minecraft:item_frame" => Tile::ITEM_FRAME,
					"minecraft:dispenser" => Tile::DISPENSER,
					"minecraft:dropper" => Tile::DROPPER,
					"minecraft:cauldron" => Tile::CAULDRON,
					"minecraft:hopper" => Tile::HOPPER,
					"minecraft:beacon" => Tile::BEACON,
					"minecraft:ender_chest" => Tile::ENDER_CHEST,
					"minecraft:bed" => Tile::BED,
					"minecraft:dl_detector" => Tile::DAY_LIGHT_DETECTOR,
					"minecraft:shulker_box" => Tile::SHULKER_BOX,
					"minecraft:piston_arm" => Tile::PISTON_ARM,
			];
	
			return $tileEntities[$tileEntityName] ?? null;
	  }
	

		/**
		 * Deserializes tiles and entities from NBT
		 *
		 * @return void
		 */
		public function initChunk(Level $level){
				if(!$this->isInit){
						$changed = false;

						$level->timings->syncChunkLoadEntitiesTimer->startTiming();
						foreach($this->NBTentities as $nbt){
							if($nbt instanceof CompoundTag){
								if($nbt["id"] === "Portal"){
									$level->addNetherPortal(new NetherPortal($nbt, $level));
									continue;
								}

								if(($id = $this->getEntityId($nbt["id"])) !== null){
									$nbt["id"] = $id;
								}

								if($nbt["id"] === EntityIds::CHEST_MINECART){
									if(isset($nbt->LootTable)){
										if(!isset($nbt->wasFilled) or !$nbt["wasFilled"]){
											try{
												if($this->fillChest($nbt)){
													$nbt->wasFilled = new ByteTag("wasFilled", 1);
												}
												/*$pos = new Position((int) $nbt["Pos"][0], (int) $nbt["Pos"][1], (int) $nbt["Pos"][2], $level);
												$level->setBlock($pos->add(0, 1, 0), Block::get(Block::AIR));
												$level->setBlock($pos, Block::get(Block::CHEST));
												$nbt = new CompoundTag("", [
													new StringTag("LootTable", $nbt["LootTable"]),
													new IntTag("x", (int) $pos->x),
													new IntTag("y", (int) $pos->y),
													new IntTag("z", (int) $pos->z),
													new StringTag("id", Tile::CHEST),
												]);
												if($this->fillChest($nbt)){
													$nbt->wasFilled = new ByteTag("wasFilled", 1);
												}
												$tile = Tile::createTile(Tile::CHEST, $level, $nbt);*/
											}catch(\Throwable $e){
												$level->getServer()->getLogger()->logException($e);
											}
										}
									}
								}

								if(($nbt["id"] === "minecraft:item_frame" or $nbt["id"] === "ItemFrame") and $nbt["Item"]["id"] === "minecraft:elytra"){
									$meta = 0;
									if(abs($nbt["Pos"][0] - floor($nbt["Pos"][0])) === 0.03125){
										$meta = 4;
									}elseif(abs($nbt["Pos"][2] - floor($nbt["Pos"][2])) === 0.03125){
										$meta = 2;
									}elseif(abs($nbt["Pos"][2] - floor($nbt["Pos"][2])) === 0.96875){
										$meta = 3;
									}elseif(abs($nbt["Pos"][0] - floor($nbt["Pos"][0])) === 0.96875){
										$meta = 1;
									}

									$this->possibleItemFrames[] = ["pos" => new Vector3($nbt["TileX"], $nbt["TileY"], $nbt["TileZ"]), "meta" => $meta];
									continue;
								}
								if(!isset($nbt->id)){
										$changed = true;
										continue;
								}

								if($nbt["Pos"] === null or (floor($nbt["Pos"][0]) >> 4) !== $this->x or (floor($nbt["Pos"][2]) >> 4) !== $this->z){
										$changed = true;
										continue; //Fixes entities allocated in wrong chunks.
								}

								if(!(($entity = Entity::createEntity($nbt["id"], $level, $nbt)) instanceof Entity)){
										$changed = true;
										continue;
								}
							}
						}
						$this->NBTentities = [];
						$level->timings->syncChunkLoadEntitiesTimer->stopTiming();

						$level->timings->syncChunkLoadTileEntitiesTimer->startTiming();
						foreach($this->NBTtiles as $nbt){
							if($nbt instanceof CompoundTag){
								if(!isset($nbt->id)){
									$changed = true;
									continue;
								}

								if(($id = $this->getTileId($nbt["id"])) !== null){
									$nbt["id"] = $id;
								}

								if(($nbt["x"] >> 4) !== $this->x or ($nbt["z"] >> 4) !== $this->z){
									$changed = true;
									continue; //Fixes tiles allocated in wrong chunks.
								}

								if($nbt["id"] === Tile::CHEST){
									if(isset($nbt->LootTable)){
										if(!isset($nbt->wasFilled) or !$nbt["wasFilled"]){
											try{
												if($this->fillChest($nbt)){
													$nbt->wasFilled = new ByteTag("wasFilled", 1);
												}
											}catch(\Throwable $e){
												$level->getServer()->getLogger()->logException($e);
											}
										}
									}
								}

								if($nbt["id"] === Tile::MOB_SPAWNER){
									if(!isset($nbt["EntityId"]) and (!isset($nbt->wasFilled) or !$nbt["wasFilled"])){
										if($level->getDimension() === Level::DIMENSION_NETHER){
											//TODO: check if nbt in nether is different from nbt in overworld
											$nbt->EntityId = new IntTag("EntityId", EntityIds::BLAZE);
										}else{
											if(isset($nbt->SpawnPotentials[0]->Entity["id"])){
												$id = $nbt->SpawnPotentials[0]->Entity["id"];
												if(($entityId = $this->getEntityId($nbt->SpawnPotentials[0]->Entity["id"])) !== null){
													$id = $entityId;
												}
												if(!is_numeric($id)){								 
													$nbt->EntityId = new IntTag("EntityId", Entity::$knownEntitiesId[$id]);
												}else{
													$nbt->EntityId = new IntTag("EntityId", $id);
												}
											}
										}
										$nbt->wasFilled = new ByteTag("wasFilled", 1);		
									}
								}

								try{
										$tile = Tile::createTile($nbt["id"], $level, $nbt);
								}catch(\Throwable $e){
									$level->getServer()->getLogger()->logException($e);
									$tile = null;
								}
								if($tile === null){
									$changed = true;
									continue;
								}
							}
						}

						$this->NBTtiles = [];
						$level->timings->syncChunkLoadTileEntitiesTimer->stopTiming();

						$this->hasChanged = $changed;

						$this->isInit = true;
				}
		}

		public function fillChest(CompoundTag $nbt): bool{
			$lootTable = explode("/", $nbt["LootTable"])[1];
			$file = dirname(__FILE__, 3) . DIRECTORY_SEPARATOR . "resources" . DIRECTORY_SEPARATOR . "loot_tables" . DIRECTORY_SEPARATOR . "chests" . DIRECTORY_SEPARATOR . $lootTable . ".json";
			if(!file_exists($file)){
				return false;
			}
			$table = json_decode(file_get_contents($file), true);
			$items = [];
			foreach($table["pools"] as $data){
				$total = 0;
				foreach($data["entries"] as $item){
					$total += $item["weight"];
				}
				$multiplier = count($data["entries"]) / ($total * count($data["entries"])) * 100;
				$randomItems = [];
				foreach($data["entries"] as $index => $item){
					$randomItems = array_merge($randomItems, array_fill(0, round($item["weight"] * $multiplier * 100), $index));
				}

				if(is_array($data["rolls"])){
					$rolls = mt_rand($data["rolls"]["min"], $data["rolls"]["max"]);
				}else{
					$rolls = $data["rolls"];
				}
				for($i = 0; $i < $rolls; $i++){
					if(count($items) === 27){
						return true;
					}
					do{
						$slot = mt_rand(0, 26);
					}while(isset($items[$slot]));
					$itemData = $data["entries"][$randomItems[array_rand($randomItems)]];
					$item = Item::get(Item::AIR, 0);
					if($itemData["type"] === "item"){
						$item = Item::fromString($itemData["name"]);
					}
					if(isset($itemData["functions"])){
						foreach($itemData["functions"] as $function){
							switch($function["function"]){
								case "set_count":
									$item->setCount(mt_rand($function["count"]["min"], $function["count"]["max"]));
									break;
								case "enchant_randomly":
								case "enchant_with_levels":
									$possible = EnchantmentLevelTable::getPossibleEnchantmentsNoConflict($item);
									if(count($possible) === 0){
										break;
									}
									$enchantments = mt_rand(1, 6);
									if($enchantments > 4){
										$enchantments = mt_rand(1, 3); //гкод чтобы уменьшить шансы на сразу 4 разных чар
									}
									for($i = 0; $i < $enchantments; $i++){
										$enchantmentId = $possible[array_rand($possible)];
										$enchantment = Enchantment::getEnchantment($enchantmentId);
										$enchantment->setLevel(mt_rand(1, Enchantment::getEnchantMaxLevel($enchantmentId)));
										$item->addEnchantment($enchantment);
									}
									break;
							}
						}
					}
					$items[$slot] = $item;
				}
			}
			$nbt->Items = new ListTag("Items", []);
			$nbt->Items->setTagType(NBT::TAG_Compound);
			foreach($items as $slot => $item){
				$nbt->Items[$slot] = $item->nbtSerialize($slot);
			}
			return true;
		}

		public function getBiomeIdArray() : string{
				return $this->biomeIds;
		}

		/**
		 * @return int[]
		 */
		public function getHeightMapArray() : array{
				return $this->heightMap->toArray();
		}

		/**
		 * @return int[]
		 */
		public function getBlockExtraDataArray() : array{
				return $this->extraData;
		}

		public function hasChanged() : bool{
				return $this->hasChanged;
		}

		/**
	 * @return void
	 */
		public function setChanged(bool $value = true){
				$this->hasChanged = $value;
		}

		/**
	 * Returns the subchunk at the specified subchunk Y coordinate, or an empty, unmodifiable stub if it does not exist or the coordinate is out of range.
	 *
	 * @param bool $generateNew Whether to create a new, modifiable subchunk if there is not one in place
	 */
		public function getSubChunk(int $y, bool $generateNew = false) : SubChunkInterface{
				if($y < 0 or $y >= $this->height){
						return $this->emptySubChunk;
				}elseif($generateNew and $this->subChunks[$y] instanceof EmptySubChunk){
						$this->subChunks[$y] = new SubChunk();
				}

				return $this->subChunks[$y];
		}

		/**
	 * Sets a subchunk in the chunk index
	 *
	 * @param bool									 $allowEmpty Whether to check if the chunk is empty, and if so replace it with an empty stub
	 */
		public function setSubChunk(int $y, SubChunkInterface $subChunk = null, bool $allowEmpty = false) : bool{
				if($y < 0 or $y >= $this->height){
						return false;
				}
				if($subChunk === null or ($subChunk->isEmpty() and !$allowEmpty)){
						$this->subChunks[$y] = $this->emptySubChunk;
				}else{
						$this->subChunks[$y] = $subChunk;
				}
				$this->hasChanged = true;
				return true;
		}

	public function getSubChunks() : SplFixedArray{
		return $this->subChunks;
	}

		/**
		 * Returns the Y coordinate of the highest non-empty subchunk in this chunk.
		 */
		public function getHighestSubChunkIndex() : int{
				for($y = $this->subChunks->count() - 1; $y >= 0; --$y){
			if($this->subChunks[$y] instanceof EmptySubChunk){
								//No need to thoroughly prune empties at runtime, this will just reduce performance.
								continue;
						}
						return $y;
				}

				return -1;
		}

		/**
		 * Returns the count of subchunks that need sending to players
		 */
		public function getSubChunkSendCount() : int{
				return $this->getHighestSubChunkIndex() + 1;
		}

		/**
		 * Disposes of empty subchunks and frees data where possible
		 */
		public function collectGarbage() : void{
				foreach($this->subChunks as $y => $subChunk){
						if($subChunk instanceof SubChunk){
								if($subChunk->isEmpty()){
										$this->subChunks[$y] = $this->emptySubChunk;
								}else{
										$subChunk->collectGarbage();
								}
						}
				}
		}

		public function threadSerialize(): string{
			$chunk = clone $this;

		}

		/**
		 * Serializes the chunk for sending to players
		 */
		public function networkSerialize(string $tiles = null): string{
				$result = "";
				$subChunkCount = $this->getSubChunkSendCount();
				$result .= chr($subChunkCount);
				for($y = 0; $y < $subChunkCount; ++$y){
					$result .= $this->subChunks[$y]->networkSerialize();
				}
				$result .= pack("v*", ...$this->heightMap)
						.	$this->biomeIds
						.	chr(0); //border block array count
				//Border block entry format: 1 byte (4 bits X, 4 bits Z). These are however useless since they crash the regular client.

				$extraData = new BinaryStream();
				$extraData->putVarInt(count($this->extraData)); //WHY, Mojang, WHY
				foreach($this->extraData as $key => $value){
						$extraData->putVarInt($key);
						$extraData->putLShort($value);
				}
				$result .= $extraData->getBuffer();

				if($tiles !== null){
					$result .= $tiles;
				}else{
					foreach($this->tiles as $tile){
						if($tile instanceof Spawnable){
							try{
								$result .= $tile->getSerializedSpawnCompound();
							}catch(\Throwable $e){}
						}
					}
				}

				return $result;
		}

		public function serializeTiles(): string{
			/*$stream = new BinaryStream();
			foreach($this->getTiles() as $tile){
				if($tile instanceof Spawnable){
					$stream->put($tile->getSerializedSpawnCompound());
				}
			}

			return $stream->getBuffer();*/

			$result = "";
			foreach($this->tiles as $tile){
				if($tile instanceof Spawnable){
					try{
						$result .= $tile->getSerializedSpawnCompound();
					}catch(\Throwable $e){}
				}elseif(is_string($tile)){
					$result .= $tile;
				}
			}

			return $result;
		}

		public static function networkDeserialize($x, $z, string $data): Chunk{
			$stream = new BinaryStream($data);
	
			$subChunkCount = $stream->getByte();
			/** @var SubChunk[] $subChunks */
			$subChunks = [];
			for($y = 0; $y < $subChunkCount; ++$y){
				$stream->getByte();
				$subChunks[] = new SubChunk($stream->get(4096), $stream->get(2048), $stream->get(2048), $stream->get(2048));
			}
			$heightMap = unpack("v*", $stream->get(512));
			$biomeIds = $stream->get(256);
			$stream->getByte();
	
			$extraData = [];
			$extraDataCount = $stream->getVarInt();
			for($i = 0; $i < $extraDataCount; ++$i){
				$extraData[$stream->getVarInt()] = $stream->getLShort();
			}

			/*$tiles = [];
			while(!$stream->feof()){
				try{
					$tiles[] = $stream->getString();
				}catch(\Throwable $e){}
			}*/
			return new Chunk($x, $z, $subChunks, [], [], $biomeIds, $heightMap, $extraData);
		}

	 /**
		 * Fast-serializes the chunk for passing between threads
		 * TODO: tiles and entities
		 */
		public function fastSerialize(bool $serializeTilesAndEntities = false) : string{
			$stream = new BinaryStream();
			$stream->putInt($this->x);
			$stream->putInt($this->z);
			$stream->putByte(($this->lightPopulated ? 4 : 0) | ($this->terrainPopulated ? 2 : 0) | ($this->terrainGenerated ? 1 : 0));
			if($this->terrainGenerated){
					//subchunks
					$count = 0;
					$subChunks = "";
					foreach($this->subChunks as $y => $subChunk){
							if($subChunk instanceof EmptySubChunk){
									continue;
							}
							++$count;
							$subChunks .= chr($y) . $subChunk->getBlockIdArray() . $subChunk->getBlockDataArray();
							if($this->lightPopulated){
									$subChunks .= $subChunk->getSkyLightArray() . $subChunk->getBlockLightArray();
							}
					}
					$stream->putByte($count);
					$stream->put($subChunks);

					//biomes
					$stream->put($this->biomeIds);
					if($this->lightPopulated){
							$stream->put(pack("v*", ...$this->heightMap));
					}
			}

			if($serializeTilesAndEntities){
				if($this->nbtSaved){
					$stream->putShort(count($this->NBTentities));
					$this->writeTagsSaved($this->NBTentities);

					$stream->putShort(count($this->NBTtiles));
					$stream->put($this->writeTagsSaved($this->NBTtiles));
				}else{
					$stream->putShort(count($this->getEntities()));
					$stream->put($this->writeTags($this->getEntities()));

					$stream->putShort(count($this->getTiles()));
					$stream->put($this->writeTags($this->getTiles()));
				}
			}

			return $stream->getBuffer();
		}

		private function writeTagsSaved(array $targets): string{
			$nbt = new NBT(NBT::LITTLE_ENDIAN);

			if(!empty($targets)){
				$nbt->setData($targets);
				return $nbt->write();
			}
			return "";
		}
		
		private function writeTags(array $targets): string{
			$nbt = new NBT(NBT::LITTLE_ENDIAN);
			$out = [];
			foreach($targets as $target){
				if(!$target->closed){
					$target->saveNBT();
					if(!isset($target->namedtag)){
						continue;
					}
					$out[] = $target->namedtag;
				}
			}

			if(!empty($targets)){
				$nbt->setData($out);
				return $nbt->write();
			}
			return "";
		}


		/**
		 * Deserializes a fast-serialized chunk
		 */
		public static function fastDeserialize(string $data, bool $deserializeTilesAndEntities = false) : Chunk{
			$stream = new BinaryStream($data);

			$x = $stream->getInt();
			$z = $stream->getInt();
			$flags = $stream->getByte();
			$lightPopulated = (bool) ($flags & 4);
			$terrainPopulated = (bool) ($flags & 2);
			$terrainGenerated = (bool) ($flags & 1);

			$subChunks = [];
			$biomeIds = "";
			$heightMap = [];
			if($terrainGenerated){
					$count = $stream->getByte();
					for($y = 0; $y < $count; ++$y){
							$subChunks[$stream->getByte()] = new SubChunk(
									$stream->get(4096), //blockids
									$stream->get(2048), //blockdata
									$lightPopulated ? $stream->get(2048) : "", //skylight
									$lightPopulated ? $stream->get(2048) : "" //blocklight
							);
					}

					$biomeIds = $stream->get(256);
					if($lightPopulated){
							/** @var int[] $unpackedHeightMap */
							$unpackedHeightMap = unpack("v*", $stream->get(512)); //unpack() will never fail here
							$heightMap = array_values($unpackedHeightMap);
					}
			}

			$entities = [];
			$tiles = [];
			if($deserializeTilesAndEntities){
				$entitiesCount = $stream->getShort();
				if($entitiesCount > 0){
						$nbt = new NBT(NBT::LITTLE_ENDIAN);
						$nbt->read($stream->get($stream->getInt()), true);
						$entities = $nbt->getData();
				}

				$tilesCount = $stream->getShort();
				if($tilesCount > 0){
						$nbt = new NBT(NBT::LITTLE_ENDIAN);
						$nbt->read($stream->get($stream->getInt()), true);
						$tiles = $nbt->getData();
				}
			}

			$chunk = new Chunk($x, $z, $subChunks, $entities, $tiles, $biomeIds, $heightMap);
			if($deserializeTilesAndEntities){
				$chunk->nbtSaved = true;
			}
			

			$chunk->setGenerated($terrainGenerated);
			$chunk->setPopulated($terrainPopulated);
			$chunk->setLightPopulated($lightPopulated);
			$chunk->setChanged(false);

			return $chunk;
		}

		/**
		 * Creates a block hash from chunk block coordinates. Used for extra data keys in chunk packets.
		 * @internal
		 *
		 * @param int $x 0-15
		 * @param int $y 0-255
		 * @param int $z 0-15
		 *
		 * @return int
		 */
		public static function chunkBlockHash(int $x, int $y, int $z) : int{
				return ($x << 12) | ($z << 8) | $y;
		}
}
