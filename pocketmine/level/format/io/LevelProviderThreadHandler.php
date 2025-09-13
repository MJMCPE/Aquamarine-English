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

declare(strict_types=1);

namespace pocketmine\level\format\io;

use pocketmine\block\BlockIds;
use pocketmine\level\Level;
use pocketmine\level\format\Chunk;
use pocketmine\math\Vector3;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ShortTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\network\mcpe\protocol\BatchPacket;
use pocketmine\network\mcpe\protocol\FullChunkDataPacket;
use pocketmine\thread\LevelProviderThread;
use pocketmine\thread\ThreadTPSCounter;
use pocketmine\tile\Tile;

/**
 * This class is used to manage threaded level providers.
 */
class LevelProviderThreadHandler{

	public const int SIGNAL_LOAD_CHUNK = 0;
	public const int SIGNAL_SAVE_CHUNK = 1;
	public const int SIGNAL_GET_ENCODED_CHUNK = 2;
	public const int SIGNAL_ENCODE_CHUNK = 3;
	public const int DATA_CHUNK = 4;
	public const int DATA_CHUNK_EMPTY = 5;
	public const int DATA_ENCODED_CHUNK = 6;
	public const int DATA_NO_ENCODED_CHUNK_CACHED = 7;

	/**
	 * @var LevelProvider[]
	 */
	private array $providers;

	/**
	 * @var string[][]
	 */
	private array $encodedChunks = [];

	private int $providerGarbageCollectionTicker = 0;

	public function __construct(private LevelProviderThread $thread, private int $maxBatchSize, private int $networkCompressionLevel){
		$this->tickProcessor();
	}

	public function getThread(): LevelProviderThread{
		return $this->thread;
	}

	public function loadProviderForLevel(int $levelId, string $provider, string $path): void{
		if(isset($this->providers[$levelId])){
			throw new \RuntimeException("Provider for level with ID $levelId already loaded");
		}
		$this->providers[$levelId] = new $provider($path);
	}

	public function getProvider(int $levelId): LevelProvider{
		if(!isset($this->providers[$levelId])){
			throw new \RuntimeException("Provider for level with ID $levelId not loaded");
		}
		return $this->providers[$levelId];
	}

	public function removeProvider(int $levelId): void{
		if(!isset($this->providers[$levelId])){
			throw new \RuntimeException("Provider for level with ID $levelId not loaded");
		}
		$this->providers[$levelId]->close();
		unset($this->providers[$levelId]);
	}

	private function tickProcessor(): void{
		$tpsCounter = new ThreadTPSCounter(LevelProviderThread::LEVEL_PROVIDER_TPS);
		while($this->thread->running){
			$start = microtime(true);
			
			$this->tick();

			$tpsCounter->updateTPS($start);
			$this->thread->setAverageTPS($tpsCounter->getTPSAverage());

			$time = microtime(true) - $start;
			if($time < LevelProviderThread::PROVIDER_TIME_PER_TICK){
				@time_sleep_until(microtime(true) + LevelProviderThread::PROVIDER_TIME_PER_TICK - $time);
			}
		}
		
		$this->stop();
	}

	public function tick(): void{
		$this->processMainToThreadQueue();
	}

	public function processMainToThreadQueue(): void{
		while(($data = $this->thread->readMainToThread()) !== null){
			try{
				if(is_string($data)){
					$this->processStringNotification(ord($data[0]), substr($data, 1));
					continue;
				}
				$data->bindToAndExecute($this);
			}catch(\Throwable $e){
				$this->thread->getLogger()->logException($e);
			}
		}
	}

	public function processStringNotification(int $id, string $data): void{
		if($id === self::SIGNAL_LOAD_CHUNK){
			$prepareChunkPacket = ord($data[0]);
			$data = substr($data, 1);

			$x = $data & 0x1FFFFF;
			$z = ($data >> 21) & 0x1FFFFF;
			$levelId = ($data >> 42) & 0x3FFFFF;
			if ($x & 0x100000) $x -= 0x200000;
			if ($z & 0x100000) $z -= 0x200000;

			$index = Level::chunkHash($x, $z);
			$chunk = $this->getProvider($levelId)->loadChunk($x, $z);
			if($chunk !== null){
				$serializedChunk = $chunk->fastSerialize(true);
				$this->thread->pushThreadToMain(chr(self::DATA_CHUNK) . chr($levelId) . $serializedChunk); //problems if more than 256 levels are loaded
				if($prepareChunkPacket){
					$buffer = $this->prepareChunkPacket($chunk);
					$this->thread->pushThreadToMain(chr(self::DATA_ENCODED_CHUNK) . chr($levelId) . pack("J", $index) . $buffer);
				}
			}else{
				$this->thread->pushThreadToMain(chr(self::DATA_CHUNK_EMPTY) . chr($levelId) . $index); //no chunk
			}
		}elseif($id === self::SIGNAL_SAVE_CHUNK){
			$levelId = ord($data[0]);
			$chunk = Chunk::fastDeserialize(substr($data, 1), true);
			$this->getProvider($levelId)->saveChunk($chunk);
		}elseif($id === self::SIGNAL_ENCODE_CHUNK){
			$levelId = ord($data[0]);
			$chunk = Chunk::fastDeserialize(substr($data, 1), true);
			$index = Level::chunkHash($chunk->getX(), $chunk->getZ());
			$buffer = $this->prepareChunkPacket($chunk);
			$this->thread->pushThreadToMain(chr(self::DATA_ENCODED_CHUNK) . chr($levelId) . pack("J", $index) . $buffer);
		}
	}

	public function prepareChunkPacket(Chunk $chunk): string{
		//$this->obfuscateChunk($chunk);

		$pk = new FullChunkDataPacket();
		$pk->chunkX = $chunk->getX();
		$pk->chunkZ = $chunk->getZ();
		$pk->data = $chunk->networkSerialize() . $this->getTilesSerializedSpawnCompound($chunk->NBTtiles);

		$batch = new BatchPacket();
		$batch->addPacket($pk);
		if($this->maxBatchSize >= 0 and strlen($batch->payload) >= $this->maxBatchSize){
			$batch->setCompressionLevel($this->networkCompressionLevel);
		}else{
			$batch->setCompressionLevel(0); //Do not compress packets under the threshold
		}
		$batch->encode();

		return $batch->buffer;
	}

	/*public function obfuscateChunk(Chunk $chunk): void{
		$replaceWIth = [
			BlockIds::GOLD_ORE, BlockIds::GOLD_BLOCK,
			BlockIds::IRON_ORE, BlockIds::IRON_BLOCK,
			BlockIds::LAPIS_ORE, BlockIds::LAPIS_BLOCK,
			BlockIds::DIAMOND_ORE, BlockIds::DIAMOND_BLOCK,
			BlockIds::REDSTONE_ORE, BlockIds::REDSTONE_BLOCK,
			BlockIds::EMERALD_ORE, BlockIds::EMERALD_BLOCK,
		];

		for($yy = 0; $yy <= 8; $yy++){
			$subchunk = $chunk->getSubChunk($yy);
			for($x = 1; $x < 15; $x++){
				for($z = 1; $z < 15; $z++){
					for($y = 1; $y < 15; $y++){
						if($subchunk->getBlockId($x, $y, $z) !== 1){
							continue;
						}

						$vector = new Vector3($chunk->getX() * 16 + $x, $yy * 16 + $y, $chunk->getZ() * 16 + $z);

						foreach([Vector3::SIDE_DOWN, Vector3::SIDE_UP, Vector3::SIDE_NORTH, Vector3::SIDE_SOUTH, Vector3::SIDE_WEST, Vector3::SIDE_EAST] as $side){
							$side = $vector->getSide($side);
							$blockId = $chunk->getBlockId($side->x & 0x0f, $side->y, $side->z & 0x0f);
							if($blockId !== BlockIds::STONE){
								continue 2;
							}
						}

						$subchunk->setBlockId($x, $y, $z, $replaceWIth[array_rand($replaceWIth)]);
					}
				}
			}
		}
	}*/

	/**
	 * @param CompoundTag[] $nbtTiles
	 * 
	*/
	public function getTilesSerializedSpawnCompound(array $nbtTiles): string{
		if(empty($nbtTiles)){
			return "";
		}

		$spawnCompound = "";
		$nbtWriter = new NBT(NBT::LITTLE_ENDIAN);
		foreach($nbtTiles as $nbt){
			if(!$nbt instanceof CompoundTag){
				continue;
			}
			if(!isset($nbt->id)){
				continue;
			}

			$compoundTag = new CompoundTag;
			$compoundTag->x = new IntTag("x", $nbt->getInt("x"));
			$compoundTag->y = new IntTag("y", $nbt->getInt("y"));
			$compoundTag->z = new IntTag("z", $nbt->getInt("z"));
			$compoundTag->id = new StringTag("id", $nbt->getString("id"));
			if(isset($nbt->CustomName)){
				$compoundTag->CustomName = $nbt->CustomName;
			}

			switch($nbt->getInt("id")){
				case Tile::BEACON:
					$compoundTag->isMovable = new ByteTag("isMovable", true);
					$compoundTag->primary = new IntTag("primary", $nbt->getInt("primary"));
					$compoundTag->secondary = new IntTag("secondary", $nbt->getInt("secondary"));
					break;

				case Tile::BED:
					$compoundTag->color = new ByteTag("color", $nbt->getBoolean("color"));
					break;

				case Tile::BREWING_STAND:
					$compoundTag->CookTime = new ShortTag("CookTime", $nbt->getShort("CookTime"));
					if(isset($nbt->Items)){
						$compoundTag->Items = $nbt->Items;
					}
					break;

				case Tile::CAULDRON:
					$compoundTag->PotionId = new ShortTag("PotionId", $nbt->getShort("PotionId"));
					$compoundTag->SplashPotion = new ByteTag("SplashPotion", $nbt->getBoolean("SplashPotion"));
					if(isset($nbt->Items)){
						$compoundTag->Items = $nbt->Items;
					}
					if(isset($nbt->CustomColor)){
						$compoundTag->CustomColor = $nbt->CustomColor;
					}
					break;

				case Tile::CHEST:
					if(isset($nbt->pairx) && isset($nbt->pairz)){
						$compoundTag->pairx = new IntTag("pairx", $nbt->getInt("pairx"));
						$compoundTag->pairz = new IntTag("pairz", $nbt->getInt("pairz"));
					}
					break;

				case Tile::DAY_LIGHT_DETECTOR:
					break;

				case Tile::DISPENSER:
					break;

				case Tile::DROPPER:
					break;

				case Tile::ENCHANT_TABLE:
					break;

				case Tile::ENDER_CHEST:
					break;

				case Tile::FLOWER_POT:
					if(isset($nbt->item)){
						$compoundTag->item = $nbt->item;
					}
					if(isset($nbt->mData)){
						$compoundTag->mData = $nbt->mData;
					}
					break;

				case Tile::FURNACE:
					$compoundTag->BurnTime = new ShortTag("BurnTime", $nbt->getShort("BurnTime"));
					$compoundTag->CookTime = new ShortTag("CookTime", $nbt->getShort("CookTime"));
					break;

				case Tile::HOPPER:
					if(isset($nbt->Lock)){
						$compoundTag->Lock = $nbt->Lock;
					}
					break;

				case Tile::ITEM_FRAME:
					$compoundTag->ItemDropChance = new FloatTag("ItemDropChance", $nbt->getFloat("ItemDropChance"));
					$compoundTag->ItemRotation = new ByteTag("ItemRotation", $nbt->getBoolean("ItemRotation"));
					if(isset($nbt->Item)){
						$compoundTag->Item = $nbt->Item;
						if(isset($nbt->Map_UUID)){
							$compoundTag->Map_UUID = $nbt->Map_UUID;
						}
					}
					break;

				case Tile::MOB_SPAWNER:
					$compoundTag->EntityId = new IntTag("EntityId", $nbt->getInt("EntityId"));
					break;

				case Tile::PISTON_ARM:
					$compoundTag->Progress = new FloatTag("Progress", $nbt->getFloat("Progress"));
					$compoundTag->State = new ByteTag("State", $nbt->getBoolean("State"));
					$compoundTag->Sticky = new ByteTag("Sticky", $nbt->getBoolean("Sticky"));
					break;

				case Tile::SHULKER_BOX:
					if(isset($nbt->Items)){
						$compoundTag->Items = $nbt->Items;
					}
					if(isset($nbt->facing)){
						$compoundTag->facing = $nbt->facing;
					}
					break;

				case Tile::SIGN:
					if(isset($nbt->Text1)){
						$compoundTag->Text1 = $nbt->Text1;
					}
					if(isset($nbt->Text2)){
						$compoundTag->Text2 = $nbt->Text2;
					}
					if(isset($nbt->Text3)){
						$compoundTag->Text3 = $nbt->Text3;
					}
					if(isset($nbt->Text4)){
						$compoundTag->Text4 = $nbt->Text4;
					}
					break;

				case Tile::SKULL:
					if(isset($nbt->SkullType)){
						$compoundTag->SkullType = $nbt->SkullType;
					}
					if(isset($nbt->Rot)){
						$compoundTag->Rot = $nbt->Rot;
					}
					break;

				default:
					break;
			}
			$nbtWriter->setData($compoundTag);
			try{
				$spawnCompound .= $nbtWriter->write(true);
			}catch(\Throwable $e){
				$this->getThread()->getLogger()->error("Error while serializing tile {$nbt->getInt("id")}");
				$this->getThread()->getLogger()->logException($e);
			}
		}
		return $spawnCompound;
	}

	/**
	 * Only for calling from the inside of the thread
	 */
	public function stop(): void{
		$this->processMainToThreadQueue();

		foreach($this->providers as $provider){
			$provider->close();
		}
		$this->providers = [];
	}
}
