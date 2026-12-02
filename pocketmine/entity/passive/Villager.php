<?php

/**
 *
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |__\__, /\__,_/\__,_/_/ /_/ /_/\__,_/ /_/ /_/ /_/\___/
 *          /_/
 *
 * @author - MaruselPlay
 * @link https://github.com/MaruselPlay/Aquamarine-Private
 * VK - https://vk.com/maruselplay
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\entity\passive;

use pocketmine\entity\Ageable;
use pocketmine\block\Bed;
use pocketmine\entity\behavior\StrollBehavior;
use pocketmine\entity\Entity;
use pocketmine\level\particle\HappyVillagerParticle;
use pocketmine\network\mcpe\protocol\AddPlayerPacket;
use pocketmine\network\mcpe\protocol\PlayerListPacket;
use pocketmine\network\mcpe\protocol\RemoveEntityPacket;
use pocketmine\utils\UUID;
use pocketmine\block\Block;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\level\Position;
use pocketmine\math\Vector3;
use pocketmine\entity\Creature;
use pocketmine\inventory\entity\VillagerTradeInventory;
use pocketmine\inventory\InventoryHolder;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\Item;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\DoubleTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\Player;

class Villager extends Passive implements Ageable, InventoryHolder {

	public const int NETWORK_ID = self::VILLAGER;

	const PROFESSION_FARMER = 0;
	const PROFESSION_LIBRARIAN = 1;
	const PROFESSION_PRIEST = 2;
	const PROFESSION_BLACKSMITH = 3;
	const PROFESSION_BUTCHER = 4;
	const PROFESSION_GENERIC = 5;

	private const int TRADE_TABLE_VERSION = 6;
	private const int DATA_PLAYER_FLAG_SLEEP = 1;
	private const int DATA_PLAYER_BED_POSITION = 29;
	private const string SLEEP_SKIN_ID = "Standard_Custom";
	/** Walking speed while strolling (the old default was 1.5). Higher = faster. */
	private const float WALK_SPEED = 2.0;
	/** Walking speed while heading to a bed. */
	private const float BED_WALK_SPEED = 0.09;
	/** The trade screen counts as closed once the player moves/looks away this much (1.1.x clients don't always send the close packet). */
	private const float TRADE_RELEASE_DISTANCE_SQ = 0.25;
	private const float TRADE_RELEASE_ANGLE = 8.0;
	/** How far (blocks) a villager looks for a free bed when it has no remembered bed. */
	private const int BED_SEARCH_RADIUS = 100;
	private const int BED_SEARCH_HEIGHT = 8;
	/** Give up on a bed after this many ticks without getting closer (blocked path). */
	private const int BED_STUCK_TICKS = 100;
	/** Add 180 here if the sleeping model's head points the wrong way on your client. */
	private const float SLEEPER_YAW_OFFSET = 0.0;

	private static ?string $sleepSkin = null;

	public float $width = 0.6;
	public float $height = 1.8;

	public ?VillagerTradeInventory $inventory = null;
	private ?Player $tradingPlayer = null;
	private bool $movingBeforeTrade = false;
	private ?Vector3 $tradeStartPos = null;
	private float $tradeStartYaw = 0.0;
	private float $tradeStartPitch = 0.0;
	private int $tradeStartTick = 0;
	private ?Vector3 $bedTarget = null;
	private ?Vector3 $waterEscapeTarget = null;
	private bool $movingBeforeWaterEscape = false;
	private ?Vector3 $bedTargetBed = null;
	private ?Vector3 $sleepBedPosition = null;
	private ?Vector3 $wakePosition = null;
	private bool $sleepingAtBed = false;
	private bool $movingBeforeBedtime = false;
	private int $nextBedSearchTick = 0;
	/** The bed this villager remembers and goes to every night (head part position). */
	private ?Vector3 $homeBed = null;
	/** @var array|null chunks still to scan for a bed: [distance, chunkX, chunkZ] */
	private ?array $bedScanChunks = null;
	private int $bedScanIndex = 0;
	/** @var bool[] beds that could not be reached tonight, "x:y:z" => true */
	private array $bedBlacklist = [];
	private float $bedWalkBest = PHP_INT_MAX;
	private int $bedWalkProgressTick = 0;
	private bool $bedIsNew = false;
	private float $sleeperYaw = 0.0;
	/** @var int[] remembered beds of all villagers: "levelId:x:y:z" => villager entity id */
	private static array $homeBedClaims = [];
	private int $nextHomeScanTick = 0;
	private int $nextWaterSearchTick = 0;
	private bool $escapingWater = false;
	private ?int $sleeperEid = null;
	private ?UUID $sleeperUuid = null;
	private ?Vector3 $sleeperPosition = null;
	/** @var Player[] */
	private array $sleeperViewers = [];

	public function initEntity(): void{
		parent::initEntity();
		if($this->getLevel()->getServer()->enableMobsBehavior){
			$this->setMoving(true);
		}
		$this->removeBehavior(2);
		foreach($this->behaviors as $behavior){
			if($behavior instanceof StrollBehavior){
				$behavior->speed = self::WALK_SPEED / 10;
			}
		}
		if(isset($this->namedtag->VillagerSleep) and $this->namedtag->VillagerSleep instanceof CompoundTag){
			$sleepRecord = $this->namedtag->VillagerSleep;
			$oldBed = $this->getLevel()->getBlockAt((int) $sleepRecord["BedX"], (int) $sleepRecord["BedY"], (int) $sleepRecord["BedZ"]);
			if($oldBed instanceof Bed and $oldBed->isOccupied()) $oldBed->setOccupied(false);
			unset($this->namedtag->VillagerSleep);
		}

		if(isset($this->namedtag->HomeBed) and $this->namedtag->HomeBed instanceof CompoundTag){
			$home = $this->namedtag->HomeBed;
			$this->homeBed = new Vector3((int) $home["X"], (int) $home["Y"], (int) $home["Z"]);
			if($this->isHomeBedClaimedByOther($this->homeBed)){
				$this->forgetHomeBed(); //another villager already owns that bed
			}else{
				self::$homeBedClaims[$this->bedClaimKey($this->homeBed)] = $this->getId();
			}
		}

		if(!isset($this->namedtag->Profession)){
			$profession = mt_rand(0, 4);
		}else{
			$profession = (int) $this->namedtag["Profession"];
		}

		if($profession > 4 or $profession < 0){
			$profession = self::PROFESSION_FARMER;
		}
		$this->setProfession($profession);

		if(!isset($this->namedtag->Offers)){
			$this->namedtag->Offers = new CompoundTag("Offers", [
				new ListTag("Recipes", [])
			]);
		}

		if(!isset($this->namedtag->TradeTableVersion) or (int) $this->namedtag["TradeTableVersion"] < self::TRADE_TABLE_VERSION){
			$this->namedtag->Offers = new CompoundTag("Offers", [
				new ListTag("Recipes", [])
			]);
			$this->addProfessionTrades();
			$this->setMoving($this->getLevel()->getServer()->enableMobsBehavior);
			$this->namedtag->TradeTableVersion = new IntTag("TradeTableVersion", self::TRADE_TABLE_VERSION);
		}
	}

	public function isBaby(){
		return (int) $this->namedtag["isBaby"] > 0;
	}

	public function saveNBT(){
		parent::saveNBT();
		$this->namedtag->Profession = new IntTag("Profession", $this->getProfession());
		if($this->tradingPlayer !== null){
			$this->namedtag->Moving = new ByteTag("Moving", $this->movingBeforeTrade ? 1 : 0);
		}elseif($this->sleepingAtBed or $this->bedTarget !== null){
			$this->namedtag->Moving = new ByteTag("Moving", $this->movingBeforeBedtime ? 1 : 0);
		}
		if($this->sleepingAtBed and $this->wakePosition !== null){
			$this->namedtag->Pos = new ListTag("Pos", [new DoubleTag("", $this->wakePosition->x), new DoubleTag("", $this->wakePosition->y), new DoubleTag("", $this->wakePosition->z)]);
		}
	}

	public function getName() : string{
		static $names = [
			self::PROFESSION_FARMER => "Farmer",
			self::PROFESSION_LIBRARIAN => "Librarian",
			self::PROFESSION_PRIEST => "Priest",
			self::PROFESSION_BLACKSMITH => "Blacksmith",
			self::PROFESSION_BUTCHER => "Butcher"
		];
		return $names[$this->getProfession()];
	}

	public function setProfession(int $profession){
		$this->namedtag->Profession = new IntTag("Profession", $profession);
		$this->setDataProperty(self::DATA_VARIANT, self::DATA_TYPE_INT, $profession);
	}

	public function getProfession() : int{
		return (int) $this->namedtag["Profession"];
	}

	public function getXpDropAmount(): int{
		return 0;
	}

	public function attack(EntityDamageEvent $source): bool{
		$this->wakeFromBed();
		if($this->tradingPlayer !== null){
			$trader = $this->tradingPlayer;
			if($this->inventory !== null){
				$trader->removeWindow($this->inventory);
			}
			$this->stopTrading($trader);
		}
		return parent::attack($source);
	}

	public function onInteract(Player $player, Item $item){
		$this->openTrading($player);
	}

	public function openTrading(Player $player): bool{
		if($player->isSpectator() or !$player->isAlive() or $this->distance($player) > 8){
			return false;
		}
		if($this->tradingPlayer !== null and $this->tradingPlayer !== $player){
			return false;
		}

		$this->wakeFromBed();
		if($this->tradingPlayer === null){
			$this->tradingPlayer = $player;
			$this->movingBeforeTrade = $this->isMoving();
			$this->setMoving(false);
		}
		$this->lookAt($player);
		$this->motionX = 0;
		$this->motionZ = 0;
		$this->updateMovement();

		$this->tradeStartPos = new Vector3($player->x, $player->y, $player->z);
		$this->tradeStartYaw = (float) $player->yaw;
		$this->tradeStartPitch = (float) $player->pitch;
		$this->tradeStartTick = $this->getLevel()->getServer()->getTick();

		$this->inventory ??= new VillagerTradeInventory($this);
		return $player->addWindow($this->inventory) !== -1;
	}

	public function stopTrading(Player $player): void{
		if($this->tradingPlayer !== $player){
			return;
		}

		$this->tradingPlayer = null;
		$this->setMoving($this->movingBeforeTrade);
		$this->movingBeforeTrade = false;
		$this->setMoving($this->isMoving() or $this->getLevel()->getServer()->enableMobsBehavior);
		$this->setCurrentBehavior(null);
		$this->yaw = fmod($this->yaw + 180, 360);
		$this->pitch = 0;
		$this->updateMovement();
	}

	private function hasTraderLeftScreen(int $currentTick): bool{
		if($this->tradeStartPos === null or $currentTick - $this->tradeStartTick <= 20){
			return false; //give the screen time to open
		}
		$trader = $this->tradingPlayer;
		if($trader->distanceSquared($this->tradeStartPos) > self::TRADE_RELEASE_DISTANCE_SQ){
			return true;
		}
		foreach([[$trader->yaw, $this->tradeStartYaw], [$trader->pitch, $this->tradeStartPitch]] as [$now, $then]){
			$diff = fmod(abs($now - $then), 360);
			if($diff > 180){
				$diff = 360 - $diff;
			}
			if($diff > self::TRADE_RELEASE_ANGLE){
				return true;
			}
		}
		return false;
	}

	public function onUpdate(int $currentTick): bool{
		if($this->tradingPlayer !== null){
			if($this->tradingPlayer->closed or !$this->tradingPlayer->isAlive() or $this->inventory === null or !in_array($this->tradingPlayer, $this->inventory->getViewers(), true)){
				$this->stopTrading($this->tradingPlayer);
			}elseif($this->hasTraderLeftScreen($currentTick)){
				//the trade screen was closed without a close packet: release the villager so it can move again
				$trader = $this->tradingPlayer;
				if($trader->getWindowId($this->inventory) !== -1){
					$trader->removeWindow($this->inventory);
				}
				$this->stopTrading($trader);
			}else{
				$this->motionX = 0;
				$this->motionZ = 0;
				$this->lookAt($this->tradingPlayer);
			}
		}

		if($this->tradingPlayer === null and !$this->updateWaterEscape($currentTick)){
			$this->updateBedtime($currentTick);
		}
		return parent::onUpdate($currentTick);
	}

	private function updateWaterEscape(int $currentTick): bool{
		$this->escapingWater = $this->isInsideOfWater();
		if(!$this->isInsideOfWater()){
			if($this->waterEscapeTarget !== null){
				$this->waterEscapeTarget = null;
				if(!$this->isMoving()) $this->setMoving($this->movingBeforeWaterEscape);
				$this->movingBeforeWaterEscape = false;
			}
			return false;
		}
		if($this->waterEscapeTarget === null){
			if($currentTick < $this->nextWaterSearchTick) return true;
			$this->nextWaterSearchTick = $currentTick + 40;
			$this->waterEscapeTarget = $this->findDryLandTarget();
			if($this->waterEscapeTarget === null) return true;
			$this->movingBeforeWaterEscape = $this->isMoving();
			$this->setMoving(false);
		}
		$dx = $this->waterEscapeTarget->x - $this->x;
		$dz = $this->waterEscapeTarget->z - $this->z;
		$distance = sqrt($dx * $dx + $dz * $dz);
		if($distance <= 0.5){
			if($this->isInsideOfWater()){
				if($this->motionY <= 0.1) $this->jump();
			}else{
				$this->waterEscapeTarget = null;
				$this->setMoving($this->movingBeforeWaterEscape or $this->getLevel()->getServer()->enableMobsBehavior);
				$this->movingBeforeWaterEscape = false;
				return false;
			}
		}
		if($distance > 0){
			$this->lookHorizontallyAt($this->waterEscapeTarget);
			$this->motionX = ($dx / $distance) * 0.09;
			$this->motionZ = ($dz / $distance) * 0.09;
		}
		return true;
	}

	protected function doSwim(): void{
		// Swimming movement replaces jump() velocity each tick, so climb toward shore here.
		$this->motionY = $this->escapingWater && $this->waterEscapeTarget !== null && $this->waterEscapeTarget->y > $this->y + 0.3 ? 0.22 : 0.084;
	}

	private function lookHorizontallyAt(Vector3 $target): void{
		$dx = $target->x - $this->x;
		$dz = $target->z - $this->z;
		$this->yaw = atan2($dz, $dx) / M_PI * 180 - 90;
		if($this->yaw < 0) $this->yaw += 360;
		$this->headYaw = $this->yaw;
		$this->pitch = 0;
	}

	private function findDryLandTarget(): ?Vector3{
		$level = $this->getLevel();
		$centerX = $this->getFloorX();
		$centerY = $this->getFloorY();
		$centerZ = $this->getFloorZ();
		$best = null;
		$bestDistance = PHP_INT_MAX;
		for($x = $centerX - 12; $x <= $centerX + 12; ++$x){
			for($y = max(1, $centerY - 2); $y <= $centerY + 6; ++$y){
				for($z = $centerZ - 12; $z <= $centerZ + 12; ++$z){
					$feet = $level->getBlockAt($x, $y, $z);
					$head = $level->getBlockAt($x, $y + 1, $z);
					$floor = $level->getBlockAt($x, $y - 1, $z);
					if($feet->getId() !== Block::AIR or $head->getId() !== Block::AIR or !$level->isFullBlock($floor)) continue;
					$distance = ($x + 0.5 - $this->x) ** 2 + ($z + 0.5 - $this->z) ** 2 + (($y - $this->y) ** 2) * 2;
					if($distance < $bestDistance){
						$bestDistance = $distance;
						$best = new Vector3($x + 0.5, $y, $z + 0.5);
					}
				}
			}
		}
		return $best;
	}

	private function updateBedtime(int $currentTick): void{
		$time = $this->getLevel()->getTimeOfDay();
		if($time < \pocketmine\level\Level::TIME_NIGHT or $time >= \pocketmine\level\Level::TIME_SUNRISE){
			$this->wakeFromBed();
			$this->bedBlacklist = [];
			if($this->homeBed === null and $currentTick >= $this->nextHomeScanTick){
				$found = $this->scanBedStep();
				if($found === false){
					$this->nextHomeScanTick = $currentTick + 600; //nothing around, look again in 30 seconds
				}elseif($found !== null){
					//found a bed during the day: it becomes this villager's bed
					$this->rememberHomeBed($found["bed"]);
					$this->sparkleVillager();
					$this->sparkleBlock($found["bed"]);
					$this->nextHomeScanTick = $currentTick + 600;
				}
			}
			return;
		}
		if($this->sleepingAtBed){

			if($this->sleepBedPosition === null or !($this->getLevel()->getBlock($this->sleepBedPosition) instanceof Bed)){
				$this->wakeFromBed();
			}else{
				$this->motionX = $this->motionY = $this->motionZ = 0;
			}
			return;
		}
		if($this->bedTarget === null and $currentTick >= $this->nextBedSearchTick){
			$target = $this->tryHomeBed();
			if($target === null){
				$step = $this->scanBedStep();
				if($step === null){
					$this->nextBedSearchTick = $currentTick + 1; //keep scanning, one chunk per tick
					return;
				}
				if($step === false){
					$this->nextBedSearchTick = $currentTick + 200; //nothing found, try again in 10 seconds
					return;
				}
				$target = $step;
			}
			$this->nextBedSearchTick = $currentTick + 40;
			$this->movingBeforeBedtime = $this->isMoving();
			$this->bedTarget = $target["stand"];
			$this->bedTargetBed = $target["bed"];
			$this->bedWalkBest = PHP_INT_MAX;
			$this->bedWalkProgressTick = $currentTick;
			$this->setMoving(false);
			if($this->homeBed === null or !$this->homeBed->equals($target["bed"])){
				//a bed it did not know yet: sparkle on the villager and on the bed
				$this->bedIsNew = true;
				$this->sparkleVillager();
				$this->sparkleBlock($target["bed"]);
			}
		}
		if($this->bedTarget === null or $this->bedTargetBed === null){
			return;
		}
		if(!($this->getLevel()->getBlock($this->bedTargetBed) instanceof Bed)){
			$this->wakeFromBed();
			$this->nextBedSearchTick = $currentTick;
			return;
		}
		$dx = $this->bedTarget->x - $this->x;
		$dz = $this->bedTarget->z - $this->z;
		$distance = sqrt($dx * $dx + $dz * $dz);
		if($distance <= 0.3 and abs($this->y - $this->bedTarget->y) <= 0.8){
			$this->startSleepingAtBed($this->bedTargetBed, $this->bedTarget);
			return;
		}
		if($distance < $this->bedWalkBest - 0.25){
			$this->bedWalkBest = $distance;
			$this->bedWalkProgressTick = $currentTick;
		}elseif($currentTick - $this->bedWalkProgressTick > self::BED_STUCK_TICKS){
			//blocked on the way: skip this bed tonight and look for another one
			$this->bedBlacklist[$this->bedTargetBed->getFloorX() . ":" . $this->bedTargetBed->getFloorY() . ":" . $this->bedTargetBed->getFloorZ()] = true;
			$this->wakeFromBed();
			$this->nextBedSearchTick = $currentTick + 20;
			return;
		}
		if($distance > 0){
			if($this->isCollidedHorizontally and $this->motionY <= 0.1){
				$this->jump();
			}
			$this->lookHorizontallyAt($this->bedTarget);
			$this->motionX = ($dx / $distance) * self::BED_WALK_SPEED;
			$this->motionZ = ($dz / $distance) * self::BED_WALK_SPEED;
		}
	}

	public function canStrollTo(Vector3 $position): bool{
		$level = $this->getLevel();
		$feet = $level->getBlock($position);
		$head = $level->getBlock($position->add(0, 1, 0));
		$floor = $level->getBlock($position->subtract(0, 1, 0));
		return !($feet instanceof \pocketmine\block\Water) && !($head instanceof \pocketmine\block\Water) && $floor->isSolid();
	}
	/**
	 * Best standing spot next to a free bed (the FOOT part is given), or null if the bed cannot be used.
	 *
	 * @return array|null ["bed" => head Vector3, "stand" => Vector3, "distance" => float]
	 */
	private function bedCandidateFor(Bed $bed): ?array{
		if($bed->isHeadPart() or $bed->isOccupied()){
			return null;
		}
		$other = $bed->getOtherHalf();
		if(!($other instanceof Bed) or $other->isOccupied()){
			return null;
		}
		$level = $this->getLevel();
		$y = $bed->getFloorY();
		$head = $other->isHeadPart() ? $other : $bed;
		if(isset($this->bedBlacklist[$head->getFloorX() . ":" . $head->getFloorY() . ":" . $head->getFloorZ()]) or $this->isHomeBedClaimedByOther($head)){
			return null;
		}
		$bedParts = [$bed->getFloorX() . ":" . $bed->getFloorZ(), $other->getFloorX() . ":" . $other->getFloorZ()];
		$best = null;
		$bestDistance = PHP_INT_MAX;
		foreach([$bed, $other] as $part){
			for($offsetX = -1; $offsetX <= 1; ++$offsetX){
				for($offsetZ = -1; $offsetZ <= 1; ++$offsetZ){
					if($offsetX === 0 and $offsetZ === 0) continue;
					$standX = $part->getFloorX() + $offsetX;
					$standZ = $part->getFloorZ() + $offsetZ;
					if(in_array($standX . ":" . $standZ, $bedParts, true)) continue;
					$feet = $level->getBlockAt($standX, $y, $standZ);
					$headSpace = $level->getBlockAt($standX, $y + 1, $standZ);
					$floor = $level->getBlockAt($standX, $y - 1, $standZ);
					if($feet->getId() !== Block::AIR or $headSpace->getId() !== Block::AIR or !$level->isFullBlock($floor)) continue;
					$distance = ($standX + 0.5 - $this->x) ** 2 + ($standZ + 0.5 - $this->z) ** 2 + (($y - $this->y) ** 2) * 2;
					if($distance < $bestDistance){
						$bestDistance = $distance;
						$best = ["bed" => new Vector3($head->getFloorX(), $head->getFloorY(), $head->getFloorZ()), "stand" => new Vector3($standX + 0.5, $y, $standZ + 0.5), "distance" => $distance];
					}
				}
			}
		}
		return $best;
	}

	private function bedClaimKey(Vector3 $head): string{
		return $this->getLevel()->getId() . ":" . $head->getFloorX() . ":" . $head->getFloorY() . ":" . $head->getFloorZ();
	}

	/** True if another living villager already calls this bed its own. */
	private function isHomeBedClaimedByOther(Vector3 $head): bool{
		$key = $this->bedClaimKey($head);
		if(!isset(self::$homeBedClaims[$key]) or self::$homeBedClaims[$key] === $this->getId()){
			return false;
		}
		$owner = $this->getLevel()->getEntity(self::$homeBedClaims[$key]);
		if($owner instanceof Villager and !$owner->isClosed()){
			return true;
		}
		unset(self::$homeBedClaims[$key]); //its owner is gone
		return false;
	}

	private function rememberHomeBed(Vector3 $head): void{
		if($this->homeBed !== null and !$this->homeBed->equals($head)){
			$this->releaseHomeBedClaim();
		}
		$this->homeBed = new Vector3($head->getFloorX(), $head->getFloorY(), $head->getFloorZ());
		self::$homeBedClaims[$this->bedClaimKey($this->homeBed)] = $this->getId();
		$this->namedtag->HomeBed = new CompoundTag("HomeBed", [
			new IntTag("X", $this->homeBed->getFloorX()),
			new IntTag("Y", $this->homeBed->getFloorY()),
			new IntTag("Z", $this->homeBed->getFloorZ())
		]);
	}

	private function releaseHomeBedClaim(): void{
		if($this->homeBed !== null and $this->getLevel() !== null){
			$key = $this->bedClaimKey($this->homeBed);
			if(isset(self::$homeBedClaims[$key]) and self::$homeBedClaims[$key] === $this->getId()){
				unset(self::$homeBedClaims[$key]);
			}
		}
	}

	private function forgetHomeBed(): void{
		$this->releaseHomeBedClaim();
		$this->homeBed = null;
		unset($this->namedtag->HomeBed);
	}

	/** Called by the job plugin / events when a bed block is broken. */
	public function onBedBlockBroken(Vector3 $pos): void{
		foreach([$this->homeBed, $this->sleepBedPosition, $this->bedTargetBed] as $bed){
			if($bed !== null and $bed->getFloorY() === $pos->getFloorY() and abs($bed->getFloorX() - $pos->getFloorX()) + abs($bed->getFloorZ() - $pos->getFloorZ()) <= 1){
				if($bed === $this->sleepBedPosition or $bed === $this->bedTargetBed){
					$this->wakeFromBed();
				}
				if($this->homeBed !== null and $bed === $this->homeBed){
					$this->forgetHomeBed();
				}
				$this->nextHomeScanTick = 0;
				$this->bedScanChunks = null;
				return;
			}
		}
	}

	/** Called when a bed is placed: homeless villagers look around again soon. */
	public function onBedBlockPlaced(Vector3 $pos): void{
		if($this->homeBed === null and ($pos->x - $this->x) ** 2 + ($pos->z - $this->z) ** 2 <= self::BED_SEARCH_RADIUS ** 2){
			$this->nextHomeScanTick = 0;
			$this->bedScanChunks = null;
		}
	}

	/** The bed this villager remembers, if it is still there and free. */
	private function tryHomeBed(): ?array{
		if($this->homeBed === null){
			return null;
		}
		$level = $this->getLevel();
		if(!$level->isChunkLoaded($this->homeBed->getFloorX() >> 4, $this->homeBed->getFloorZ() >> 4)){
			return null; //not loaded right now: keep remembering it
		}
		$block = $level->getBlock($this->homeBed);
		if(!($block instanceof Bed)){
			$this->forgetHomeBed(); //the bed was removed
			return null;
		}
		$foot = $block->isHeadPart() ? $block->getOtherHalf() : $block;
		if(!($foot instanceof Bed)){
			$this->forgetHomeBed();
			return null;
		}
		if(($this->homeBed->x + 0.5 - $this->x) ** 2 + ($this->homeBed->z + 0.5 - $this->z) ** 2 > self::BED_SEARCH_RADIUS ** 2){
			return null;
		}
		return $this->bedCandidateFor($foot);
	}

	/**
	 * Looks for a free bed within BED_SEARCH_RADIUS, one chunk per call (nearest chunks first) so a 100 block
	 * search does not stall the server.
	 *
	 * @return array|false|null the bed once found, false when nothing was found, null while still scanning
	 */
	private function scanBedStep(){
		$level = $this->getLevel();
		if($this->bedScanChunks === null){
			$rc = (int) ceil(self::BED_SEARCH_RADIUS / 16);
			$cx = $this->getFloorX() >> 4;
			$cz = $this->getFloorZ() >> 4;
			$list = [];
			for($dx = -$rc; $dx <= $rc; ++$dx){
				for($dz = -$rc; $dz <= $rc; ++$dz){
					$list[] = [$dx * $dx + $dz * $dz, $cx + $dx, $cz + $dz];
				}
			}
			usort($list, static fn(array $a, array $b): int => $a[0] <=> $b[0]);
			$this->bedScanChunks = $list;
			$this->bedScanIndex = 0;
		}
		if($this->bedScanIndex >= count($this->bedScanChunks)){
			$this->bedScanChunks = null;
			return false;
		}
		[, $chunkX, $chunkZ] = $this->bedScanChunks[$this->bedScanIndex++];
		if(!$level->isChunkLoaded($chunkX, $chunkZ)){
			return null;
		}
		$chunk = $level->getChunk($chunkX, $chunkZ, false);
		if($chunk === null){
			return null;
		}
		$minY = max(1, $this->getFloorY() - self::BED_SEARCH_HEIGHT);
		$maxY = min(127, $this->getFloorY() + self::BED_SEARCH_HEIGHT);
		$best = null;
		$bestDistance = PHP_INT_MAX;
		for($lx = 0; $lx < 16; ++$lx){
			for($lz = 0; $lz < 16; ++$lz){
				for($y = $minY; $y <= $maxY; ++$y){
					if($chunk->getBlockId($lx, $y, $lz) !== Block::BED_BLOCK){
						continue;
					}
					$wx = ($chunkX << 4) + $lx;
					$wz = ($chunkZ << 4) + $lz;
					if(($wx + 0.5 - $this->x) ** 2 + ($wz + 0.5 - $this->z) ** 2 > self::BED_SEARCH_RADIUS ** 2){
						continue;
					}
					$bed = $level->getBlockAt($wx, $y, $wz);
					if(!($bed instanceof Bed)){
						continue;
					}
					$candidate = $this->bedCandidateFor($bed);
					if($candidate !== null and $candidate["distance"] < $bestDistance){
						$bestDistance = $candidate["distance"];
						$best = $candidate;
					}
				}
			}
		}
		if($best !== null){
			$this->bedScanChunks = null;
			return $best;
		}
		return null;
	}

	private function sparkleAt(float $x, float $y, float $z, float $spread): void{
		$level = $this->getLevel();
		for($i = 0; $i < 12; ++$i){
			$level->addParticle(new HappyVillagerParticle(new Vector3(
				$x + mt_rand(-100, 100) / 100 * $spread,
				$y + mt_rand(0, 100) / 100 * $spread,
				$z + mt_rand(-100, 100) / 100 * $spread
			)));
		}
	}

	private function sparkleVillager(): void{
		$this->sparkleAt($this->x, $this->y + 0.6, $this->z, 0.5);
	}

	private function sparkleBlock(Vector3 $block): void{
		$this->sparkleAt($block->getFloorX() + 0.5, $block->getFloorY() + 0.6, $block->getFloorZ() + 0.5, 0.6);
	}

	private function startSleepingAtBed(Vector3 $bedPosition, Vector3 $standPosition): void{
		$bed = $this->getLevel()->getBlock($bedPosition);
		if(!($bed instanceof Bed) or $bed->isOccupied()){
			$this->nextBedSearchTick = $this->getLevel()->getServer()->getTick() + 40;
			$this->wakeFromBed();
			return;
		}
		$bed->setOccupied(true);
		$this->namedtag->VillagerSleep = new CompoundTag("VillagerSleep", [
			new IntTag("BedX", $bedPosition->getFloorX()),
			new IntTag("BedY", $bedPosition->getFloorY()),
			new IntTag("BedZ", $bedPosition->getFloorZ())
		]);
		$this->rememberHomeBed($bedPosition);
		$this->sleepBedPosition = clone $bedPosition;
		$this->wakePosition = clone $standPosition;
		$this->sleepingAtBed = true;
		$this->motionX = $this->motionY = $this->motionZ = 0;
		$this->setDataProperty(self::DATA_BED_POSITION, self::DATA_TYPE_POS, [$bedPosition->getFloorX(), $bedPosition->getFloorY(), $bedPosition->getFloorZ()]);
		$this->setDataFlag(self::DATA_PLAYER_FLAGS, self::DATA_PLAYER_FLAG_SLEEP, true, self::DATA_TYPE_BYTE);
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_RESTING, true);
		$this->teleport(new Position($bedPosition->x + 0.5, $bedPosition->y + 0.6, $bedPosition->z + 0.5, $this->getLevel()));
		$this->showSleeper($bedPosition);
		if($this->bedIsNew){
			$this->bedIsNew = false;
			$this->sparkleVillager();
			$this->sparkleBlock($bedPosition);
		}
	}


	/**
	 * The skin of the sleeping villager. Put your own 64x64 PNG (player skin layout) at
	 * src/pocketmine/resources/Villagers/resources/villager_sleep_skin.png and restart. Needs the GD extension;
	 * without GD (or without a valid PNG) the raw villager_sleep_skin.rgba next to it is used instead.
	 */
	private static function loadSleepSkin(): string{
		if(self::$sleepSkin === null){
			self::$sleepSkin = "";
			$dir = \pocketmine\PATH . "src/pocketmine/resources/Villagers/resources/";

			if(is_file($dir . "villager_sleep_skin.png") and function_exists("imagecreatefrompng")){
				$image = @imagecreatefrompng($dir . "villager_sleep_skin.png");
				if($image !== false){
					if(imagesx($image) === 64 and imagesy($image) === 64){
						imagepalettetotruecolor($image);
						imagealphablending($image, false);
						$data = "";
						for($y = 0; $y < 64; ++$y){
							for($x = 0; $x < 64; ++$x){
								$color = imagecolorat($image, $x, $y);
								$alpha = 255 - (int) round((($color >> 24) & 0x7F) * 255 / 127);
								$data .= chr(($color >> 16) & 0xFF) . chr(($color >> 8) & 0xFF) . chr($color & 0xFF) . chr($alpha);
							}
						}
						self::$sleepSkin = $data;
					}
					imagedestroy($image);
				}
			}

			if(self::$sleepSkin === ""){
				$path = $dir . "villager_sleep_skin.rgba";
				$data = is_file($path) ? file_get_contents($path) : false;
				self::$sleepSkin = (is_string($data) and strlen($data) === 64 * 64 * 4) ? $data : "";
			}
		}
		return self::$sleepSkin;
	}

	/**
	 * Player models are the only ones the 1.1.7 client can draw lying down, so while the villager sleeps it is hidden
	 * and a player-model "sleeper" wearing the villager skin is shown on the bed instead (packets only, no extra entity).
	 */
	private function showSleeper(Vector3 $bedPosition): void{
		if(self::loadSleepSkin() === ""){
			return; //skin file missing: keep the normal villager visible
		}
		$offset = (float) $this->getLevel()->getServer()->getAdvancedProperty("player.sleep-y-offset", -0.5);
		$this->sleeperEid = Entity::$entityCount++;
		$this->sleeperUuid = UUID::fromRandom();
		$this->sleeperPosition = new Vector3($bedPosition->getFloorX() + 0.5, $bedPosition->getFloorY() + $offset, $bedPosition->getFloorZ() + 0.5);
		$headBlock = $this->getLevel()->getBlock($bedPosition);
		$footBlock = $headBlock instanceof Bed ? $headBlock->getOtherHalf() : null;
		if($footBlock instanceof Bed){
			//a lying player's face points up when its body yaw looks from the pillow towards the foot of the bed
			$yaw = atan2(-($footBlock->getFloorX() - $bedPosition->getFloorX()), $footBlock->getFloorZ() - $bedPosition->getFloorZ()) / M_PI * 180 + self::SLEEPER_YAW_OFFSET;
			$this->sleeperYaw = fmod($yaw + 360, 360);
		}else{
			$this->sleeperYaw = (float) $this->yaw;
		}
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_INVISIBLE, true);
		foreach($this->getViewers() as $viewer){
			$this->spawnSleeperTo($viewer);
		}
	}

	private function hideSleeper(): void{
		foreach($this->sleeperViewers as $viewer){
			$this->removeSleeperFrom($viewer);
		}
		$this->sleeperViewers = [];
		$this->sleeperEid = null;
		$this->sleeperUuid = null;
		$this->sleeperPosition = null;
		if(!$this->closed){
			$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_INVISIBLE, false);
		}
	}

	private function spawnSleeperTo(Player $player): void{
		if($this->sleeperEid === null or $this->sleeperPosition === null or $this->sleepBedPosition === null or isset($this->sleeperViewers[$player->getLoaderId()])){
			return;
		}
		$server = $this->getLevel()->getServer();
		//Sent synchronously on purpose: a 16KB skin is normally compressed on another thread and would arrive AFTER the
		//AddPlayerPacket (and after the list removal below), so the client would show a default Steve skin.
		$list = new PlayerListPacket();
		$list->type = PlayerListPacket::TYPE_ADD;
		$list->entries[] = [$this->sleeperUuid, $this->sleeperEid, "Villager", self::SLEEP_SKIN_ID, self::loadSleepSkin()];
		$list->encode();
		$list->isEncoded = true;
		$server->batchPackets([$player], [$list], true);

		$pk = new AddPlayerPacket();
		$pk->uuid = $this->sleeperUuid;
		$pk->username = "Villager";
		$pk->eid = $this->sleeperEid;
		$pk->x = $this->sleeperPosition->x;
		$pk->y = $this->sleeperPosition->y;
		$pk->z = $this->sleeperPosition->z;
		$pk->yaw = $this->sleeperYaw;
		$pk->headYaw = $this->sleeperYaw;
		$pk->pitch = 0;
		$pk->item = Item::get(Item::AIR, 0, 0);
		$pk->metadata = [
			self::DATA_FLAGS => [self::DATA_TYPE_LONG, 0],
			self::DATA_AIR => [self::DATA_TYPE_SHORT, 400],
			self::DATA_NAMETAG => [self::DATA_TYPE_STRING, ""],
			self::DATA_PLAYER_FLAGS => [self::DATA_TYPE_BYTE, 1 << self::DATA_PLAYER_FLAG_SLEEP],
			self::DATA_PLAYER_BED_POSITION => [self::DATA_TYPE_POS, [$this->sleepBedPosition->getFloorX(), $this->sleepBedPosition->getFloorY(), $this->sleepBedPosition->getFloorZ()]]
		];
		$player->dataPacket($pk);
		$remove = new PlayerListPacket();
		$remove->type = PlayerListPacket::TYPE_REMOVE;
		$remove->entries[] = [$this->sleeperUuid];
		$remove->encode();
		$remove->isEncoded = true;
		$server->batchPackets([$player], [$remove], true);
		$this->sleeperViewers[$player->getLoaderId()] = $player;
	}

	private function removeSleeperFrom(Player $player): void{
		if($this->sleeperEid !== null and isset($this->sleeperViewers[$player->getLoaderId()])){
			$pk = new RemoveEntityPacket();
			$pk->eid = $this->sleeperEid;
			$player->dataPacket($pk);
		}
		unset($this->sleeperViewers[$player->getLoaderId()]);
	}

	public function spawnTo(Player $player): void{
		parent::spawnTo($player);
		if($this->sleepingAtBed and isset($this->hasSpawned[$player->getLoaderId()])){
			$this->spawnSleeperTo($player);
		}
	}

	public function despawnFrom(Player $player, bool $fully = true){
		$this->removeSleeperFrom($player);
		parent::despawnFrom($player, $fully);
	}

	public function close(){
		$this->releaseHomeBedClaim();
		$this->hideSleeper();
		parent::close();
	}

	private function wakeFromBed(): void{
		if(!$this->sleepingAtBed and $this->bedTarget === null){
			return;
		}
		$wasSleeping = $this->sleepingAtBed;
		$this->nextBedSearchTick = $this->getLevel()->getServer()->getTick() + 100;
		$this->sleepingAtBed = false;
		if($this->sleepBedPosition !== null){
			$bed = $this->getLevel()->getBlock($this->sleepBedPosition);
			if($bed instanceof Bed and $bed->isOccupied()) $bed->setOccupied(false);
		}
		unset($this->namedtag->VillagerSleep);
		$this->hideSleeper();
		$this->setDataProperty(self::DATA_BED_POSITION, self::DATA_TYPE_POS, [0, 0, 0]);
		$this->setDataFlag(self::DATA_PLAYER_FLAGS, self::DATA_PLAYER_FLAG_SLEEP, false, self::DATA_TYPE_BYTE);
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_RESTING, false);
		if($wasSleeping and $this->wakePosition !== null and !$this->closed){
			$this->teleport(new Position($this->wakePosition->x, $this->wakePosition->y, $this->wakePosition->z, $this->getLevel()));
		}
		$this->sleepBedPosition = null;
		$this->wakePosition = null;
		$this->bedTarget = null;
		$this->bedTargetBed = null;
		if(!$this->isMoving()) $this->setMoving($this->movingBeforeBedtime);
		$this->movingBeforeBedtime = false;
		$this->motionX = $this->motionZ = 0;
	}

	private function addProfessionTrades(): void{
		$tradeFiles = [
			self::PROFESSION_FARMER => ["farmer_trades.json"],
			self::PROFESSION_LIBRARIAN => ["librarian_trades.json"],
			self::PROFESSION_PRIEST => ["cleric_trades.json"],
			self::PROFESSION_BLACKSMITH => [],
			self::PROFESSION_BUTCHER => ["butcher_trades.json"]
		];
		if($this->getProfession() === self::PROFESSION_BLACKSMITH){
			$blacksmithTypes = ["armorer_trades.json", "tool_smith_trades.json", "weapon_smith_trades.json"];
			if(!isset($this->namedtag->BlacksmithTradeType)){
				$this->namedtag->BlacksmithTradeType = new IntTag("BlacksmithTradeType", mt_rand(0, count($blacksmithTypes) - 1));
			}
			$type = (int) $this->namedtag["BlacksmithTradeType"];
			if($type < 0 or $type >= count($blacksmithTypes)){
				$type = mt_rand(0, count($blacksmithTypes) - 1);
				$this->namedtag->BlacksmithTradeType = new IntTag("BlacksmithTradeType", $type);
			}
			$tradeFiles[self::PROFESSION_BLACKSMITH] = [$blacksmithTypes[$type]];
		}
		$basePath = \pocketmine\PATH . "src/pocketmine/resources/Villagers/resources/trades/";

		foreach($tradeFiles[$this->getProfession()] ?? $tradeFiles[self::PROFESSION_FARMER] as $fileName){
			$filePath = $basePath . $fileName;
			if(!is_file($filePath)){
				continue;
			}
			$table = json_decode(file_get_contents($filePath), true);
			if(!is_array($table)){
				continue;
			}

			foreach($table["tiers"] ?? [] as $tierIndex => $tier){
				$tierTrades = $tier["trades"] ?? [];
				if(count($tierTrades) > 0){
					$selectionCount = $tierIndex === 0 ? min(2, count($tierTrades)) : 1;
					if(count($tierTrades) > $selectionCount){
						$selectedKeys = (array) array_rand($tierTrades, $selectionCount);
						$tierTrades = array_intersect_key($tierTrades, array_flip($selectedKeys));
					}
				}
				$tierTrades = array_values($tierTrades);
				shuffle($tierTrades);
				foreach($tierTrades as $trade){
					$wants = $trade["wants"] ?? [];
					$gives = $trade["gives"] ?? [];
					$buyA = isset($wants[0]) ? $this->createTradeItem($wants[0]) : null;
					$sell = isset($gives[0]) ? $this->createTradeItem($gives[0]) : null;
					$buyB = isset($wants[1]) ? $this->createTradeItem($wants[1]) : null;
					if($buyA !== null and $sell !== null){
						$this->applyTradeFunctions($gives[0]["functions"] ?? [], $sell, $buyA);
						$this->addTradeItems(!empty($trade["reward_exp"]) ? 1 : 0, 7, $buyA, $sell, $buyB);
					}
				}
			}
		}
	}

	/**
	 * Applies the "functions" of a trade table entry to the item the villager sells.
	 * Only enchant_book_for_trading is supported (librarian enchanted books); the others are ignored.
	 */
	private function applyTradeFunctions(array $functions, Item $sell, Item $price): void{
		foreach($functions as $function){
			if(($function["function"] ?? "") === "enchant_book_for_trading"){
				$this->enchantBookForTrading($function, $sell, $price);
			}
		}
	}

	/**
	 * Gives the book a random enchantment and sets the emerald price from the enchantment level like vanilla:
	 * cost = base_cost + random(base_random_cost + level * per_level_random_cost) + level * per_level_cost,
	 * doubled for treasure enchantments (mending, frost walker), at most 64.
	 */
	private function enchantBookForTrading(array $function, Item $book, Item $price): void{
		$id = mt_rand(0, Enchantment::TYPE_MENDING);
		$level = mt_rand(1, max(1, (int) Enchantment::getEnchantMaxLevel($id)));

		$enchantment = Enchantment::getEnchantment($id);
		$enchantment->setLevel($level);
		$book->addEnchantment($enchantment);

		$cost = (int) ($function["base_cost"] ?? 2)
			+ mt_rand(0, max(0, (int) ($function["base_random_cost"] ?? 5) + $level * (int) ($function["per_level_random_cost"] ?? 10) - 1))
			+ $level * (int) ($function["per_level_cost"] ?? 3);
		if($id === Enchantment::TYPE_MENDING or $id === Enchantment::TYPE_FROST_WALKER){
			$cost *= 2;
		}
		$price->setCount(max(1, min(64, $cost)));
	}

	private function createTradeItem(array $definition): ?Item{
		if(!isset($definition["item"])){ return null; }

		$itemParts = explode(":", (string) $definition["item"], 2);
		$itemId = (int) $itemParts[0];
		$itemMeta = isset($itemParts[1]) ? (int) $itemParts[1] : 0;
		$quantity = $definition["quantity"] ?? 1;
		if(is_array($quantity)){
			$minimum = (int) ($quantity["min"] ?? 1);
			$maximum = (int) ($quantity["max"] ?? $minimum);
			$quantity = mt_rand($minimum, max($minimum, $maximum));
		}
		return Item::get($itemId, $itemMeta, max(1, (int) $quantity));
	}

	public function addTradeItems(int $rewardExp, int $maxUses, Item $buyA, Item $sell, Item $buyB = null){
		$tradeItems = [
			$buyA->nbtSerialize(-1, "buyA"),
			new IntTag("maxUses", $maxUses),
			new ByteTag("rewardExp", $rewardExp),
			$sell->nbtSerialize(-1, "sell"),
			new IntTag("uses", 0),
		];
		if($buyB !== null){
			$tradeItems[] = $buyB->nbtSerialize(-1, "buyB");
		}

		$recipes = $this->getOffers()->Recipes;
		$recipes[count($recipes)] = new CompoundTag("", $tradeItems);
		$this->namedtag->Offers = new CompoundTag("Offers", [
			$recipes
		]);
	}

	public function getOffers(): CompoundTag{
		return $this->namedtag->Offers;
	}

	public function getInventory(): ?VillagerTradeInventory{
		return $this->inventory;
	}
}
