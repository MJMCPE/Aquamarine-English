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

namespace pocketmine;

use pocketmine\command\{Command, CommandSender};
use pocketmine\entity\{
	Vehicle,
	Arrow,
	Attribute,
	Effect,
	Entity,
	projectile\FishingHook,
	Human,
	Item as DroppedItem,
	Living,
	Projectile,
	neutral\Enderman,
};
use pocketmine\event\{
	block\ItemFrameDropItemEvent,
	entity\EntityCombustByEntityEvent,
	entity\EntityDamageByBlockEvent,
	entity\EntityDamageByEntityEvent,
	entity\EntityDamageEvent,
	entity\EntityShootBowEvent,
	entity\ProjectileLaunchEvent,
	inventory\CraftItemEvent,
	inventory\InventoryCloseEvent,
	inventory\InventoryPickupArrowEvent,
	inventory\InventoryPickupItemEvent,
	player\cheat\PlayerIllegalMoveEvent,
	player\PlayerAchievementAwardedEvent,
	player\PlayerAnimationEvent,
	player\PlayerBedEnterEvent,
	player\PlayerBedLeaveEvent,
	player\PlayerChatEvent,
	player\PlayerCommandPreprocessEvent,
	player\PlayerDeathEvent,
	player\PlayerDropItemEvent,
	player\PlayerExhaustEvent,
	player\PlayerGameModeChangeEvent,
	player\PlayerInteractEvent,
	player\PlayerItemConsumeEvent,
	player\PlayerJoinEvent,
	player\PlayerJumpEvent,
	player\PlayerKickEvent,
	player\PlayerLoginEvent,
	player\PlayerMoveEvent,
	player\PlayerPreLoginEvent,
	player\PlayerQuitEvent,
	player\PlayerRespawnEvent,
	player\PlayerTextPreSendEvent,
	player\PlayerToggleFlightEvent,
	player\PlayerToggleGlideEvent,
	player\PlayerToggleSneakEvent,
	player\PlayerToggleSprintEvent,
	player\PlayerTransferEvent,
	player\fish\PlayerUseFishingRodEvent,
	player\PlayerUsePortalEvent,
	server\DataPacketReceiveEvent,
	server\DataPacketSendEvent,
	TextContainer,
	Timings,
	TranslationContainer,
};
use pocketmine\inventory\{
	Transaction,
	AnvilInventory,
	BaseTransaction,
	BigShapedRecipe,
	BigShapelessRecipe,
	DropItemTransaction,
	EnchantInventory,
	FloatingInventory,
	FurnaceInventory,
	Inventory,
	InventoryHolder,
	ShapedRecipe,
	ShapelessRecipe,
	SimpleTransactionQueue,
};
use pocketmine\item\{
	enchantment\Enchantment,
	FilledMap, Item
};
use pocketmine\level\{
	ChunkLoader, format\Chunk,
	Level, Location, NetherPortal, Position,
	sound\LaunchSound,
};
use pocketmine\level\particle\FloatingTextParticle;
use pocketmine\math\{AxisAlignedBB, Vector3};
use pocketmine\nbt\{
	NBT,
	tag\ByteTag,
	tag\CompoundTag,
	tag\DoubleTag,
	tag\FloatTag,
	tag\IntTag,
	tag\ListTag,
	tag\LongTag,
	tag\ShortTag,
	tag\StringTag,
};
use pocketmine\network\mcpe\protocol\{
	ContainerClosePacket,
	AdventureSettingsPacket,
	AnimatePacket,
	AvailableCommandsPacket,
	BatchPacket,
	ChangeDimensionPacket,
	ChunkRadiusUpdatedPacket,
	CommandStepPacket,
	ContainerSetContentPacket,
	ContainerSetSlotPacket,
	DataPacket,
	DisconnectPacket,
	EntityEventPacket,
	InteractPacket,
	LevelEventPacket,
	LevelSoundEventPacket,
	MobEquipmentPacket,
	MovePlayerPacket,
	PlayerActionPacket,
	PlayStatusPacket,
	ProtocolInfo,
	ResourcePackChunkDataPacket,
	ResourcePackClientResponsePacket,
	ResourcePackDataInfoPacket,
	ResourcePacksInfoPacket,
	ResourcePackStackPacket,
	RespawnPacket,
	ServerToClientHandshakePacket,
	SetEntityMotionPacket,
	SetPlayerGameTypePacket,
	SetSpawnPositionPacket,
	SetTitlePacket,
	StartGamePacket,
	TakeItemEntityPacket,
	TextPacket,
	TransferPacket,
	UpdateAttributesPacket,
	UpdateBlockPacket,
};
use pocketmine\block\{Block, Fire, Air, Bed};
use pocketmine\network\mcpe\encryption\{EncryptionContext, PrepareEncryptionTask};
use pocketmine\network\mcpe\{VerifyLoginTask, PacketLimiter};
use pocketmine\network\mcpe\protocol\AddPlayerPacket;
use pocketmine\network\mcpe\protocol\MoveEntityPacket;
use pocketmine\network\mcpe\protocol\RemoveEntityPacket;
use pocketmine\network\mcpe\raklib\RakLibInterface;
use pocketmine\level\generator\ender\Ender;
use pocketmine\permission\{PermissibleBase, PermissionAttachment};
use pocketmine\tile\{ItemFrame, Spawnable};
use pocketmine\utils\{TextFormat, UUID};
use pocketmine\metadata\MetadataValue;
use pocketmine\network\SourceInterface;
use pocketmine\plugin\Plugin;
use pocketmine\player\DataPacketHandler;
use pocketmine\resourcepacks\ResourcePack;
use pocketmine\event\player\cheat\PlayerUseCheat;

/**
 * Main class that handles networking, recovery, and packet sending to the server part
 */
class Player extends Human implements CommandSender, InventoryHolder, ChunkLoader, IPlayer {

	public const SURVIVAL = 0;
	public const CREATIVE = 1;
	public const ADVENTURE = 2;
	public const SPECTATOR = 3;
	public const VIEW = Player::SPECTATOR;
	public const NEEDED_PIXELS = 70; // Кол-во нужных пикселей в скине

	public const SKIN_WIDTH_MAP = [
		64 * 32 * 4 => 64,
		64 * 64 * 4 => 64,
		128 * 128 * 4 => 128,
	];
	public const SKIN_HEIGHT_MAP = [
		64 * 32 * 4 => 32,
		64 * 64 * 4 => 64,
		128 * 128 * 4 => 128,
	];

	private const STATUS_UNDENTIFIED = 0;
	private const STATUS_HAVE_ALL_PACKS = 1;
	private const STATUS_LOGINED = 2;

	private const MOVES_PER_TICK = 2;
	private const MOVE_BACKLOG_SIZE = 100 * self::MOVES_PER_TICK; //100 ticks backlog (5 seconds)
	private const CLOCK_DRIFT_MAX = 60;

	const CRAFTING_SMALL = 0;
	const CRAFTING_BIG = 1;
	const CRAFTING_ANVIL = 2;
	const CRAFTING_ENCHANT = 3;

	private const RESOURCE_PACK_CHUNK_SIZE = 128 * 1024; //128KB

	private bool $resourcePacksInfoSend = false;
	private bool $resourcePacksSend = false;
	public bool $playedBefore = false;
	public bool $awaitingTeleport = false;
	public bool $awaitingDimensionChange = false;
	public bool $spawned = false;
	public bool $loggedIn = false;
	public bool $bypassInventoryCheck = false;
	public bool $hackingFlag = false;
	public int $gamemode = -1;
	public int $takeLevel = 0;
	public int $craftingType = self::CRAFTING_SMALL; //0 = 2x2 crafting, 1 = 3x3 crafting, 2 = anvil, 3 = enchanting
	public float $creationTime = 0;
	public float $breakcooldown = 0;
	public array $achievements = [];
	public array $usedChunks = [];
	public array $selectedLev = [];
	public array $selectedPos = [];
	public array $windowIndex = [];
	public array $clientData = [];
	public PacketLimiter $packetBatchLimiter;
	public PacketLimiter $gamePacketLimiter;
	public ?SourceInterface $interface = null;
	public ?FishingHook $fishingHook = null;
	public ?Vector3 $fromPos = null;
	public float $stepHeight = 0.6;

	private ?NetherPortal $portal = null;
	private bool $needSpawnPlatform = false;
	private int $portalTime = 0;
	private ?int $loaderId = null;
	private float $ping = 0;
	private array $batchedPackets = [];
	private array $needACK = [];
	private array $messageQueue = [];
	private ?DataPacketHandler $dataPacketHandler;
	private ?PermissibleBase $perm = null;
	private ?Position $spawnPosition = null;

	protected $randomClientId; //TODO: надо сделать проверку на валидность при логин пакете
	protected bool $connected = true;
	protected bool $awaitingEncryptionHandshake = false;
	protected bool $xboxAuthenticated = false;
	protected bool $removeFormat = true;
	protected bool $autoJump = true;
	protected bool $allowFlight = false;
	protected bool $flying = false;
	protected bool $allowMovementCheats = false;
	protected bool $shouldSendStatus = false;
	protected int $portalDelay = 0;
	protected int $sessionId;
	protected int $windowCnt = 2;
	protected int $messageCounter = 2;
	protected int $protocol = -1;
	protected int $port = 0;
	protected int $startAction = -1;
	protected int $deviceOS = -1;
	protected int $currentInputMode = -1;
	protected int $defaultInputMode = -1;
	protected int $guiScale = 0;
	protected int $nextChunkOrderRun = 10;
	protected int $viewDistance = -1;
	protected int $chunksPerTick = 0;
	protected int $spawnThreshold = 0;
	protected int $spawnChunkLoadCount = 0;
	protected int $inAirTicks = 0;
	protected float $lastEnderPearlUse = 0;
	protected int $loginStatus = self::STATUS_UNDENTIFIED;
	protected float $moveRateLimit = 10 * self::MOVES_PER_TICK;
	protected ?float $lastMovementProcess = null;
	protected string $ip = "";
	protected string $username = "";
	protected string $fakeusername = "";
	protected string $iusername = "";
	protected string $displayName = "";
	protected string $languageCode = "en_UK";
	protected string $deviceModel = "";
	protected array $windows = [];
	protected array $permanentWindows = [];
	protected array $loadQueue = [];
	protected array $hiddenPlayers = []; /**raw UUID (string) => bool */
	protected array $personalCreativeItems = [];
  protected array $visibilityStates = [];
	protected array $floatingTexts = [];
	protected ?Vector3 $sleeping = null;
	protected ?Vector3 $forceMoveSync = null;
	protected ?EncryptionContext $cipher = null;
	protected int $sneak = 0;//antiUseCheat

	/**
	 * Validates the given username.
	 */
	public static function isValidUserName(?string $name): bool{
		if($name === null){
			return false;
		}

		$lname = strtolower($name);
		$len = strlen($name);
		return $lname !== "rcon" and $lname !== "console" and $len >= 1 and $len <= 16 and preg_match("/[^A-Za-z0-9_]/", $name) === 0;
	}

	public function linkHookToPlayer(FishingHook $entity): bool{
		if($entity->isAlive()){
			$this->setFishingHook($entity);
			$pk = new EntityEventPacket();
			$pk->eid = $this->getFishingHook()->getId();
			$pk->event = EntityEventPacket::FISH_HOOK_POSITION;
			$this->server->broadcastPacket($this->level->getPlayers(), $pk);
			
			return true;
		}
		return false;
	}

	public function unlinkHookFromPlayer(): bool{
		if($this->fishingHook instanceof FishingHook){
			$pk = new EntityEventPacket();
			$pk->eid = $this->fishingHook->getId();
			$pk->event = EntityEventPacket::FISH_HOOK_TEASE;
			$this->server->broadcastPacket($this->getLevel()->getPlayers(), $pk);
			$this->setFishingHook(null);
			return true;
		}
		return false;
	}

	public function isFishing(): bool{
		return $this->fishingHook instanceof FishingHook;
	}

	public function getFishingHook(): ?FishingHook{
		return $this->fishingHook;
	}

	public function setFishingHook(?FishingHook $fishingHook): void{
		$this->fishingHook = $fishingHook;
	}

	public function getGuiScale(): int{
		return $this->guiScale;
	}

	public function getDeviceModel(): ?string{
		return $this->deviceModel;
	}

	public function getDeviceOS(): ?int{
		return $this->deviceOS;
	}

	public function getDeviceOSName(): ?string{
		return ["Unknown", "Android", "iOS", "MacOS", "FireOS", "GearVR", "HoloLens", "Windows 10", "Windows", "Dedicated", "Orbis", "NX"][$this->getDeviceOS()];
	}

	public function getItemInHand(): Item{
		return $this->inventory->getItemInHand();
	}

	public function getLeaveMessage(): TranslationContainer{
		return new TranslationContainer(TextFormat::YELLOW . "%multiplayer.player.left", [
			$this->getDisplayName()
		]);
	}

	public function getClientId(): int{
		return $this->randomClientId;
	}

	public function isBanned(){
		return $this->server->getNameBans()->isBanned($this->getLowerCaseName());
	}

	public function setBanned($value){
		if($value){
			$this->server->getNameBans()->addBan($this->getName(), null, null, null);
			$this->kick(TextFormat::RED . "You have been banned");
		}else{
			$this->server->getNameBans()->remove($this->getName());
		}
	}

	public function isWhitelisted() : bool{
		return $this->server->isWhitelisted($this->getLowerCaseName());
	}

	public function setWhitelisted($add){
		if($add){
			$this->server->addWhitelist($this->getLowerCaseName());
		}else{
			$this->server->removeWhitelist($this->getLowerCaseName());
		}
	}

	public function getPlayer(){
		return $this;
	}

	public function getSessionId(): int{
		return $this->sessionId;
	}

	/**
	 * Returns the player's UUID. This should be the preferred method to identify a player.
	 * It does not change if the player changes their username.
	 *
	 * All players will have a UUID, regardless of whether they are logged into Xbox Live or not. However, note that
	 * non-XBL players can fake their UUIDs.
	 *
	 * WARNING: DO NOT trust this before PlayerLoginEvent. Before PlayerLoginEvent, the player hasn't yet been
	 * authenticated, and any of their data might be faked.
	 *
	 * @return UUID|null
	 */
	public function getUniqueId(): ?UUID{
		return parent::getUniqueId();
	}

	public function getFirstPlayed(){
		return $this->namedtag instanceof CompoundTag ? $this->namedtag["firstPlayed"] : null;
	}

	public function getLastPlayed(){
		return $this->namedtag instanceof CompoundTag ? $this->namedtag["lastPlayed"] : null;
	}

	public function hasPlayedBefore(): bool{
		return $this->playedBefore;
	}

	public function setAllowFlight(bool $value): void{
		$this->allowFlight = $value;
		$this->sendSettings();
	}

	public function getAllowFlight() : bool{
		return $this->allowFlight;
	}

	public function setFlying(bool $value): void{
		if($this->flying !== $value){
			$this->flying = $value;
			$this->resetFallDistance();
			$this->sendSettings();
		}
	}

	public function isFlying() : bool{
		return $this->flying;
	}

	public function setAutoJump(bool $value): void{
		$this->autoJump = $value;
		$this->sendSettings();
	}

	public function hasAutoJump() : bool{
		return $this->autoJump;
	}

	public function allowMovementCheats() : bool{
		return $this->allowMovementCheats;
	}

	public function setAllowMovementCheats(bool $value = false): void{
		$this->allowMovementCheats = $value;
	}

	public function spawnTo(Player $player): void{
		if($this->spawned and $player->spawned and $this->isAlive() and $player->isAlive() and $player->canSee($this) and !$this->isSpectator()){
			parent::spawnTo($player);
		}
	}

	public function getServer(): Server{
		return $this->server;
	}

	public function getRemoveFormat() : bool{
		return $this->removeFormat;
	}

	/**
	 * @return void
	 */
	public function setRemoveFormat(bool $remove = true): void{
		$this->removeFormat = $remove;
	}

	public function canSee(Player $player): bool{
		return !isset($this->hiddenPlayers[$player->getRawUniqueId()]);
	}

	public function hidePlayer(Player $player): void{
		if($player === $this){
			return;
		}
		$this->hiddenPlayers[$player->getRawUniqueId()] = true;
		$player->despawnFrom($this);
	}

	public function showPlayer(Player $player): void{
		if($player === $this){
			return;
		}
		unset($this->hiddenPlayers[$player->getRawUniqueId()]);
		if($player->isOnline()){
			$player->spawnTo($this);
		}
	}

	public function canCollideWith(Entity $entity) : bool{
		return false;
	}

	public function canBeCollidedWith() : bool{
		return !$this->isSpectator() and parent::canBeCollidedWith();
	}

	public function resetFallDistance(){
		parent::resetFallDistance();
		$this->inAirTicks = 0;
	}

	public function getViewDistance() : int{
		return $this->viewDistance;
	}

	/**
	 * @return void
	 */
	public function setViewDistance(int $distance): void{
		$this->viewDistance = $this->server->getAllowedViewDistance($distance);

		$this->spawnThreshold = (int) (min($this->viewDistance, $this->server->getProperty("chunk-sending.spawn-radius", 4)) ** 2 * M_PI);

		$this->nextChunkOrderRun = 0;

		$pk = new ChunkRadiusUpdatedPacket();
		$pk->radius = $this->viewDistance;
		$this->dataPacket($pk);

		$this->server->getLogger()->debug("Setting view distance for " . $this->getName() . " to " . $this->viewDistance . " (requested " . $distance . ")");
	}

	/**
	 * @return bool
	 */
	public function isOnline() : bool{
		return $this->connected and $this->loggedIn;
	}

	/**
	 * @return bool
	 */
	public function isOp() : bool{
		return $this->server->isOp($this->getName());
	}

	/**
	 * @param bool $value
	 */
	public function setOp($value){
		if($value === $this->isOp()){
			return;
		}

		if($value){
			$this->server->addOp($this->getName());
		}else{
			$this->server->removeOp($this->getName());
		}

		$this->sendSettings();
	}

	public function isPermissionSet($name){
		return $this->perm->isPermissionSet($name);
	}

	public function hasPermission($name){
		if($this->closed){
			throw new \InvalidStateException("Trying to get permissions of closed player");
		}
		return $this->perm->hasPermission($name);
	}

	public function addAttachment(Plugin $plugin, $name = null, $value = null): ?PermissionAttachment{
		if($this->perm === null) return null;
		return $this->perm->addAttachment($plugin, $name, $value);
	}


	public function removeAttachment(PermissionAttachment $attachment): bool{
		if($this->perm === null){
			return false;
		}
		$this->perm->removeAttachment($attachment);
		return true;
	}

	public function recalculatePermissions(): void{
		$this->server->getPluginManager()->unsubscribeFromPermission(Server::BROADCAST_CHANNEL_USERS, $this);
		$this->server->getPluginManager()->unsubscribeFromPermission(Server::BROADCAST_CHANNEL_ADMINISTRATIVE, $this);

		if($this->perm === null){
			return;
		}

		$this->perm->recalculatePermissions();

		if($this->spawned){
			if($this->hasPermission(Server::BROADCAST_CHANNEL_USERS)){
					$this->server->getPluginManager()->subscribeToPermission(Server::BROADCAST_CHANNEL_USERS, $this);
				}
				if($this->hasPermission(Server::BROADCAST_CHANNEL_ADMINISTRATIVE)){
					$this->server->getPluginManager()->subscribeToPermission(Server::BROADCAST_CHANNEL_ADMINISTRATIVE, $this);
				}

			$this->sendCommandData();
		}
	}

	public function getEffectivePermissions(): array{
		return $this->perm->getEffectivePermissions();
	}

	public function sendCommandData(): void{
		$data = [];
		$count = 0;
		foreach($this->server->getCommandMap()->getCommands() as $command){
			if($this->hasPermission($command->getPermission()) or $command->getPermission() === null) {
				if (($cmdData = $command->generateCustomCommandData($this)) !== null){
					++$count;
					$data[$command->getName()]["versions"][0] = $cmdData;
				}
			}
		}

		if($count > 0){
			//TODO: structure checking
			$pk = new AvailableCommandsPacket();
			$pk->commands = json_encode($data);
			$this->dataPacket($pk);
		}
	}

	/**
	 * @param SourceInterface $interface
	 * @param string					$ip
	 * @param int						 $port
	 */
	public function __construct(SourceInterface $interface, string $ip, int $port, int $sessionId){
		$this->interface = $interface;
		$this->sessionId = $sessionId;
		$this->perm = new PermissibleBase($this);
		$this->namedtag = new CompoundTag();
		$this->server = Server::getInstance();
		$this->ip = $ip;
		$this->port = $port;
		$this->loaderId = Level::generateChunkLoaderId($this);
		$this->chunksPerTick = (int) $this->server->getProperty("chunk-sending.per-tick", 4);
		$this->spawnThreshold = (int) (($this->server->getProperty("chunk-sending.spawn-radius", 4) ** 2) * M_PI);
		$this->spawnPosition = null;
		$this->gamemode = $this->server->getGamemode();
		$this->setLevel($this->server->getDefaultLevel());
		$this->boundingBox = new AxisAlignedBB(0, 0, 0, 0, 0, 0);

		$this->uuid = null;
		$this->rawUUID = null;

		$this->creationTime = microtime(true);

		$this->allowMovementCheats = (bool) $this->server->getProperty("player.anti-cheat.allow-movement-cheats", false);

		$this->packetBatchLimiter = new PacketLimiter("Packet Batches", RakLibInterface::INCOMING_PACKET_BATCH_PER_TICK, RakLibInterface::INCOMING_PACKET_BATCH_BUFFER_TICKS);
		$this->gamePacketLimiter = new PacketLimiter("Game Packets", RakLibInterface::INCOMING_GAME_PACKETS_PER_TICK, RakLibInterface::INCOMING_GAME_PACKETS_BUFFER_TICKS);

		$this->dataPacketHandler = new DataPacketHandler($this);
	}

	public function removeAchievement(string $achievementId): void{
		if($this->hasAchievement($achievementId)){
			$this->achievements[$achievementId] = false;
		}
	}

	/**
	 * @param string $achievementId
	 *
	 * @return bool
	 */
	public function hasAchievement(string $achievementId) : bool{
		if(!isset(Achievement::$list[$achievementId]) or !isset($this->achievements)){
			$this->achievements = [];

			return false;
		}

		return isset($this->achievements[$achievementId]) and $this->achievements[$achievementId] != false;
	}

	public function isAuthenticated(): bool{
		return $this->xboxAuthenticated;
	}

	/**
	 * @return bool
	 */
	public function isConnected() : bool{
		return $this->connected;
	}

	/**
	 * Gets the "friendly" name to display of this player to use in the chat.
	 *
	 * @return string
	 */
	public function getDisplayName(): ?string{
		return $this->displayName;
	}

	/**
	 * @param string $name
	 */
	public function setDisplayName(string $name): void{
		$this->displayName = $name;
		if($this->spawned){
			$this->server->updatePlayerListData($this->getUniqueId(), $this->getId(), $this->getDisplayName(), $this->getSkinId(), $this->getSkinData());
		}
	}

	/**
	 * @param string $str
	 * @param string $skinId
	 */
	public function setSkin($str, $skinId){
		parent::setSkin($str, $skinId);
		if($this->spawned){
			$this->server->updatePlayerListData($this->getUniqueId(), $this->getId(), $this->getDisplayName(), $skinId, $str);
		}
	}

	public function getAddress() : string{
		return $this->ip;
	}

	public function getPort() : int{
		return $this->port;
	}

	public function isSleeping() : bool{
		return $this->sleeping !== null;
	}

	public function getInAirTicks(): int{
		return $this->inAirTicks;
	}

	/**
	 * @param Level $targetLevel
	 *
	 * @return bool|void
	 */
	protected function switchLevel(Level $targetLevel){
		$oldLevel = $this->getLevel();
		if(parent::switchLevel($targetLevel)){
			if($oldLevel !== null){
					foreach($this->usedChunks as $index => $d){
						Level::getXZ($index, $X, $Z);
						$this->unloadChunk($X, $Z, $oldLevel);
					}
			}

			$this->usedChunks = [];
			$this->loadQueue = [];

			if($oldLevel->getDimension() !== $targetLevel->getDimension()){
				$pk = new ChangeDimensionPacket();
				$pk->dimension = $targetLevel->getDimension();
				if($oldLevel->getDimension() === Level::DIMENSION_NETHER and $targetLevel->getDimension() === Level::DIMENSION_NORMAL){
					$pk->x = $this->x * 8;
					$pk->y = $this->y * 8;
					$pk->z = $this->z * 8;
				}elseif($oldLevel->getDimension() === Level::DIMENSION_NORMAL and $targetLevel->getDimension() === Level::DIMENSION_NETHER){
					$pk->x = $this->x / 8;
					$pk->y = $this->y / 8;
					$pk->z = $this->z / 8;
				}else{
					$pk->x = $this->x;
					$pk->y = $this->y;
					$pk->z = $this->z;
				}
				$this->dataPacket($pk);
			}else{
				/*$pk = new ChangeDimensionPacket();
				$pk->dimension = Level::DIMENSION_NETHER;
				$pk->x = $this->x;
				$pk->y = $this->y + 1;
				$pk->z = $this->z;
				$this->dataPacket($pk);
				$this->awaitingDimensionChange = true;*/
			}

			$this->getLevel()->sendTime($this);
			$targetLevel->getWeather()->sendWeather($this);

			if($this->spawned){
				$this->spawnToAll();
			}
		}
	}

	/**
	 * @return void
	 */
	private function unloadChunk($x, $z, Level $level = null){
		$level = $level ?? $this->getLevel();
		$index = Level::chunkHash($x, $z);
		if(isset($this->usedChunks[$index])){
			foreach($level->getChunkEntities($x, $z) as $entity){
				if($entity !== $this){
					$entity->despawnFrom($this);
				}
			}

			unset($this->usedChunks[$index]);
		}
		$level->unregisterChunkLoader($this, $x, $z);
		unset($this->loadQueue[$index]);
	}

	/**
	 * @return Position
	 */
	public function getSpawn(){
		if($this->getLevel() instanceof Level and $this->getLevel()->getDimension() !== Level::DIMENSION_NORMAL){
			return $this->getServer()->getDefaultLevel()->getSafeSpawn();
		}elseif($this->hasValidSpawnPosition()){
			return $this->spawnPosition;
		}else{
			$level = $this->server->getDefaultLevel();

			return $level->getSafeSpawn();
		}
	}

	/**
	 * @return bool
	 */
	public function hasValidSpawnPosition() : bool{
		return $this->spawnPosition !== null and $this->spawnPosition->isValid();
	}

	public function sendChunk(int $x, int $z, BatchPacket $payload){
		if($this->connected === false){
			return;
		}

		$this->usedChunks[Level::chunkHash($x, $z)] = true;
		$this->dataPacket($payload);

		if($this->spawned){
			foreach($this->getLevel()->getChunkEntities($x, $z) as $entity){
				if($entity !== $this and !$entity->closed and $entity->isAlive()){
					$entity->spawnTo($this);
				}
			}
		}

		if($this->spawnChunkLoadCount !== -1 and ++$this->spawnChunkLoadCount >= $this->spawnThreshold){
			$this->doFirstSpawn();
		}
	}

	public function setPing(float $ping): void{
		$this->ping = $ping;
	}

	public function getPing(): float{
		return $this->ping;
	}

	public function getBiome(): int{
		return $this->getLevel()->getBiomeId($this->getFloorX(), $this->getFloorZ());
	}

	/**
	 * Gets client's current input mode
	 *
	 * @return int
	 */
	public function getCurrentInputMode() : int{
		return $this->currentInputMode; 
	}

	public function sendPing() {
		if ($this->ping <= 150) {
			$this->sendMessage("§7(§6Система§7) §cОтличное соеденение ({$this->ping}ms)");
		} elseif ($this->ping <= 250) {
			$this->sendMessage("§7(§6Система§7) §cХорошее соеденение ({$this->ping}ms)");
		} else {
			$this->sendMessage("§7(§6Система§7) §cУжасное соеденение ({$this->ping}ms)");
		}
	}

	protected function sendNextChunk(){
		if(!$this->isConnected() or $this->loginStatus !== self::STATUS_LOGINED){
			return;
		}

		Timings::$playerChunkSendTimer->startTiming();

		$count = 0;
		foreach($this->loadQueue as $index => $distance){
			if($count >= $this->chunksPerTick){
				break;
			}

			$X = null;
			$Z = null;
			Level::getXZ($index, $X, $Z);
			assert(is_int($X) and is_int($Z));

			++$count;

			$this->usedChunks[$index] = false;
			$this->getLevel()->registerChunkLoader($this, $X, $Z, false);

			if(!$this->getLevel()->populateChunk($X, $Z)){
				continue;
			}

			unset($this->loadQueue[$index]);
			$this->getLevel()->requestChunk($X, $Z, $this);
		}

		Timings::$playerChunkSendTimer->stopTiming();
	}

	protected function doFirstSpawn(): void{
		if($this->spawned || !$this->constructed){
			return; //avoid player spawning twice (this can only happen on 3.x with a custom malicious client)
		}
		$this->spawned = true;
		$this->setImmobile(false);

		if($this->hasPermission(Server::BROADCAST_CHANNEL_USERS)){
			$this->server->getPluginManager()->subscribeToPermission(Server::BROADCAST_CHANNEL_USERS, $this);
		}
		if($this->hasPermission(Server::BROADCAST_CHANNEL_ADMINISTRATIVE)){
			$this->server->getPluginManager()->subscribeToPermission(Server::BROADCAST_CHANNEL_ADMINISTRATIVE, $this);
		}

		$this->sendPotionEffects($this);

		$this->sendData($this);

		$pk = new PlayStatusPacket();
		$pk->status = PlayStatusPacket::PLAYER_SPAWN;
		$this->dataPacket($pk);

		$this->spawnChunkLoadCount = -1;

		$this->noDamageTicks = 60;

		foreach($this->usedChunks as $index => $hasSent){
			if(!$hasSent){
				continue; //this will happen when the chunk is ready to send
			}
			Level::getXZ($index, $chunkX, $chunkZ);
			foreach($this->getLevel()->getChunkEntities($chunkX, $chunkZ) as $entity){
				if($entity !== $this and !$entity->closed and $entity->isAlive()){
					$entity->spawnTo($this);
				}
			}
		}

		$this->allowFlight = (($this->gamemode == 3) or ($this->gamemode == 1));
		$this->setHealth($this->getHealth());

		$this->server->getPluginManager()->callEvent($ev = new PlayerJoinEvent($this, new TranslationContainer(TextFormat::YELLOW . "%multiplayer.player.joined", [
			$this->getDisplayName()
		])));

		if($ev->isCancelled()){
			return;
		}

		if($this->getPing() >= 1000){
			$this->close("", "У вас слишком большой пинг");
			return;
		}

		if(!$this->checkSkin()){
			$this->close("", "На нашем сервере нельзя использовать невидимые скины");
			return;
		}

		$this->sendSettings();

		if(strlen(trim((string) $msg = $ev->getJoinMessage())) > 0){
			if($this->server->playerMsgType === Server:: PLAYER_MSG_TYPE_MESSAGE) $this->server->broadcastMessage($msg);
			elseif($this->server->playerMsgType === Server::PLAYER_MSG_TYPE_TIP) $this->server->broadcastTip(str_replace("@player", $this->getName(), $this->server->playerLoginMsg));
			elseif($this->server->playerMsgType === Server::PLAYER_MSG_TYPE_POPUP) $this->server->broadcastPopup(str_replace("@player", $this->getName(), $this->server->playerLoginMsg));
		}

		$this->server->onPlayerLogin($this);
		$this->spawnToAll();
		$this->getLevel()->getWeather()->sendWeather($this);

		if($this->server->dserverConfig["enable"] and $this->server->dserverConfig["queryAutoUpdate"]){
			$this->server->updateQuery();
		}

		/*if($this->server->getUpdater()->hasUpdate() and $this->hasPermission(Server::BROADCAST_CHANNEL_ADMINISTRATIVE)){
			$this->server->getUpdater()->showPlayerUpdate($this);
		}*/

		if($this->getHealth() <= 0){
			$this->respawn();
		}

		if ($this->inventory !== null) {
			$this->inventory->sendContents($this);
				$this->inventory->sendArmorContents($this);
		}

		if ($this->offhandInventory !== null) {
			$this->offhandInventory->sendContents($this);
		}
	}

	public function checkSkin(){
		$skinData = $this->getSkinData();
		$size = strlen($skinData);
		$width = self::SKIN_WIDTH_MAP[$size];
		$height = self::SKIN_HEIGHT_MAP[$size];
		$pos = -1;
		$pixelsNeeded = (int)((100 - self::NEEDED_PIXELS) / 100 * ($width * $height));
		for ($y = 0; $y < $height; $y++) {
			for ($x = 0; $x < $width; $x++) {
				if (ord($skinData[$pos += 4]) === 255) {
					if (--$pixelsNeeded === 0) {
						return true;
					}
				}
			}
		}
		return false;
	}

	protected function sendRespawnPacket(Vector3 $pos){
		$pk = new RespawnPacket();
		$pk->x = $pos->x;
		$pk->y = $pos->y + $this->baseOffset;
		$pk->z = $pos->z;
		$this->dataPacket($pk);
	}

	public function orderChunks(?Vector3 $pos = null): void{
		if(!$this->isConnected() or $this->viewDistance === -1 or $this->loginStatus !== self::STATUS_LOGINED){
			return;
		}

		Timings::$playerChunkOrderTimer->startTiming();

		$radius = $this->server->getAllowedViewDistance($this->viewDistance);
		$radiusSquared = $radius ** 2;

		$newOrder = [];
		$unloadChunks = $this->usedChunks;

		if($pos === null){
			$centerX = $this->getFloorX() >> 4;
			$centerZ = $this->getFloorZ() >> 4;
		}else{
			$centerX = $pos->getFloorX() >> 4;
			$centerZ = $pos->getFloorZ() >> 4;
		}

		for($x = 0; $x < $radius; ++$x){
			for($z = 0; $z <= $x; ++$z){
				if(($x ** 2 + $z ** 2) > $radiusSquared){
					break; //skip to next band
				}

				//If the chunk is in the radius, others at the same offsets in different quadrants are also guaranteed to be.

				/* Top right quadrant */
				if(!isset($this->usedChunks[$index = Level::chunkHash($centerX + $x, $centerZ + $z)]) or $this->usedChunks[$index] === false){
					$newOrder[$index] = true;
				}
				unset($unloadChunks[$index]);

				/* Top left quadrant */
				if(!isset($this->usedChunks[$index = Level::chunkHash($centerX - $x - 1, $centerZ + $z)]) or $this->usedChunks[$index] === false){
					$newOrder[$index] = true;
				}
				unset($unloadChunks[$index]);

				/* Bottom right quadrant */
				if(!isset($this->usedChunks[$index = Level::chunkHash($centerX + $x, $centerZ - $z - 1)]) or $this->usedChunks[$index] === false){
					$newOrder[$index] = true;
				}
				unset($unloadChunks[$index]);

				/* Bottom left quadrant */
				if(!isset($this->usedChunks[$index = Level::chunkHash($centerX - $x - 1, $centerZ - $z - 1)]) or $this->usedChunks[$index] === false){
					$newOrder[$index] = true;
				}
				unset($unloadChunks[$index]);

				if($x !== $z){
					/* Top right quadrant mirror */
					if(!isset($this->usedChunks[$index = Level::chunkHash($centerX + $z, $centerZ + $x)]) or $this->usedChunks[$index] === false){
						$newOrder[$index] = true;
					}
					unset($unloadChunks[$index]);

					/* Top left quadrant mirror */
					if(!isset($this->usedChunks[$index = Level::chunkHash($centerX - $z - 1, $centerZ + $x)]) or $this->usedChunks[$index] === false){
						$newOrder[$index] = true;
					}
					unset($unloadChunks[$index]);

					/* Bottom right quadrant mirror */
					if(!isset($this->usedChunks[$index = Level::chunkHash($centerX + $z, $centerZ - $x - 1)]) or $this->usedChunks[$index] === false){
						$newOrder[$index] = true;
					}
					unset($unloadChunks[$index]);

					/* Bottom left quadrant mirror */
					if(!isset($this->usedChunks[$index = Level::chunkHash($centerX - $z - 1, $centerZ - $x - 1)]) or $this->usedChunks[$index] === false){
						$newOrder[$index] = true;
					}
					unset($unloadChunks[$index]);
				}
			}
		}

		foreach($unloadChunks as $index => $bool){
			Level::getXZ($index, $X, $Z);
			$this->unloadChunk($X, $Z);
		}

		$this->loadQueue = $newOrder;

		Timings::$playerChunkOrderTimer->stopTiming();
	}

	/**
	 * Batch a Data packet into the channel list to send at the end of the tick
	 */
	public function batchDataPacket(DataPacket $packet) : bool{
		if($this->connected === false){
			return false;
		}

		$timings = Timings::getSendDataPacketTimings($packet);
		$timings->startTiming();
		$this->server->getPluginManager()->callEvent($ev = new DataPacketSendEvent($this, $packet));
		if($ev->isCancelled()){
			$timings->stopTiming();
			return false;
		}

		$this->batchedPackets[] = clone $packet;
		$timings->stopTiming();
		return true;
	}

		/**
	 * @return bool|int
	 */
	public function dataPacket(DataPacket $packet, bool $needACK = false, bool $immediate = false){
		if(!$this->isConnected()){
			return false;
		}

		//Basic safety restriction. TODO: improve this
		if(!$this->loggedIn and !$packet->canBeSentBeforeLogin()){
			throw new \InvalidArgumentException("Attempted to send " . get_class($packet) . " to " . $this->getName() . " too early");
		}

		$timings = Timings::getSendDataPacketTimings($packet);
		$timings->startTiming();
		try{
			$this->server->getPluginManager()->callEvent($ev = new DataPacketSendEvent($this, $packet));
			if($ev->isCancelled()){
				return false;
			}

			$identifier = $this->interface->putPacket($this->sessionId, $packet, $needACK, $immediate);

			if($needACK and $identifier !== null){
				$this->needACK[$identifier] = false;
				return $identifier;
			}

			return true;
		}finally{
			$timings->stopTiming();
		}
	}

	/**
	 * @param DataPacket $packet
	 * @param bool			 $needACK
	 *
	 * @return bool|int
	 */
	public function directDataPacket(DataPacket $packet, $needACK = false){
		if(!$this->isConnected()){
			return false;
		}

		//Basic safety restriction. TODO: improve this
		if(!$this->loggedIn and !$packet->canBeSentBeforeLogin()){
			throw new \InvalidArgumentException("Attempted to send " . get_class($packet) . " to " . $this->getName() . " too early");
		}

		$timings = Timings::getSendDataPacketTimings($packet);
		$timings->startTiming();
		try{
				$this->server->getPluginManager()->callEvent($ev = new DataPacketSendEvent($this, $packet));
				if($ev->isCancelled()){
					$timings->stopTiming();
					return false;
				}

				$identifier = $this->interface->putPacket($this->sessionId, $packet, $needACK, true);

				if($needACK and $identifier !== null){
					$this->needACK[$identifier] = false;
					return $identifier;
				}

				return true;
		}finally{
			$timings->stopTiming();
		}
	}

	/**
	 * @param Vector3 $pos
	 *
	 * @return boolean
	 */
	public function sleepOn(Vector3 $pos){
		if(!$this->isOnline()){
			return false;
		}

		$pos = $pos->floor();
		$b = $this->getLevel()->getBlock($pos);

		$this->server->getPluginManager()->callEvent($ev = new PlayerBedEnterEvent($this, $b));
		if($ev->isCancelled()){
			return false;
		}

		if($b instanceof Bed){
			$b->setOccupied();
		}

		$this->sleeping = clone $pos;

		$this->setDataProperty(self::DATA_PLAYER_BED_POSITION, self::DATA_TYPE_POS, [$pos->x, $pos->y, $pos->z]);
		$this->setDataFlag(self::DATA_PLAYER_FLAGS, self::DATA_PLAYER_FLAG_SLEEP, true, self::DATA_TYPE_BYTE);

		$this->setSpawn($pos);

		$this->getLevel()->sleepTicks = 60;

		return true;
	}

	/**
	 * Sets the spawnpoint of the player (and the compass direction) to a Vector3, or set it on another world with a
	 * Position object
	 *
	 * @param Vector3|Position $pos
	 *
	 * @return void
	 */
	public function setSpawn(Vector3 $pos){
		if(!($pos instanceof Position)){
			$level = $this->getLevel();
		}else{
			$level = $pos->getLevel();
		}
		$this->spawnPosition = new Position($pos->x, $pos->y, $pos->z, $level);
		$pk = new SetSpawnPositionPacket();
		$pk->x = $this->spawnPosition->getFloorX();
		$pk->y = $this->spawnPosition->getFloorY();
		$pk->z = $this->spawnPosition->getFloorZ();
		$pk->spawnType = SetSpawnPositionPacket::TYPE_PLAYER_SPAWN;
		$pk->spawnForced = false;
		$this->dataPacket($pk);
	}

	public function stopSleep(){
		if($this->sleeping instanceof Vector3){
			$b = $this->getLevel()->getBlock($this->sleeping);
			if($b instanceof Bed){
				$b->setOccupied(false);
			}
			$this->server->getPluginManager()->callEvent($ev = new PlayerBedLeaveEvent($this, $b));

			$this->sleeping = null;
			$this->setDataProperty(self::DATA_PLAYER_BED_POSITION, self::DATA_TYPE_POS, [0, 0, 0]);
			$this->setDataFlag(self::DATA_PLAYER_FLAGS, self::DATA_PLAYER_FLAG_SLEEP, false, self::DATA_TYPE_BYTE);


			$this->getLevel()->sleepTicks = 0;

			$pk = new AnimatePacket();
			$pk->eid = $this->id;
			$pk->action = PlayerAnimationEvent::WAKE_UP;
			$this->dataPacket($pk);
		}

	}

	/**
	 * @param string $achievementId
	 *
	 * @return bool
	 */
	public function awardAchievement($achievementId){
		if(isset(Achievement::$list[$achievementId]) and !$this->hasAchievement($achievementId)){
			foreach(Achievement::$list[$achievementId]["requires"] as $requirementId){
				if(!$this->hasAchievement($requirementId)){
					return false;
				}
			}
			$this->server->getPluginManager()->callEvent($ev = new PlayerAchievementAwardedEvent($this, $achievementId));
			if(!$ev->isCancelled()){
				$this->achievements[$achievementId] = true;
				Achievement::broadcast($this, $achievementId);

				return true;
			}else{
				return false;
			}
		}

		return false;
	}

	/**
	 * @return int
	 */
	public function getGamemode() : int{
		return $this->gamemode;
	}

	/**
	 * @internal
	 *
	 * Returns a client-friendly gamemode of the specified real gamemode
	 * This function takes care of handling gamemodes known to MCPE (as of 1.1.0.3, that includes Survival, Creative and Adventure)
	 *
	 * TODO: remove this when Spectator Mode gets added properly to MCPE
	 *
	 * @param int $gamemode
	 *
	 * @return int
	 */
	public static function getClientFriendlyGamemode(int $gamemode) : int{
		$gamemode &= 0x03;
		if($gamemode === Player::SPECTATOR){
			return Player::CREATIVE;
		}

		return $gamemode;
	}

	/**
	 * Sets the gamemode, and if needed, kicks the Player.
	 *
	 * @param bool $client if the client made this change in their GUI
	 */
	public function setGamemode(int $gm, bool $client = false){
		if($gm < 0 or $gm > 3 or $this->gamemode === $gm){
			return false;
		}

		$this->server->getPluginManager()->callEvent($ev = new PlayerGameModeChangeEvent($this, $gm));
		if($ev->isCancelled()){
			if($client){ //gamemode change by client in the GUI
				$this->sendGamemode();
			}
			return false;
		}

		if($this->server->autoClearInv){
			if ($this->inventory !== null) {
				$this->inventory->clearAll();
			}

			if ($this->offhandInventory !== null) {
				$this->offhandInventory->clearAll();
			}
		}

		$this->gamemode = $gm;

		$this->allowFlight = $this->isCreative();
		if($this->isSpectator()){
			$this->setFlying(true);
			$this->keepMovement = true;
			$this->onGround = false;

			//TODO: HACK! this syncs the onground flag with the client so that flying works properly
			//this is a yucky hack but we don't have any other options :(
			$this->sendPosition($this, null, null, MovePlayerPacket::MODE_TELEPORT);

			$this->despawnFromAll();

			// Client automatically turns off flight controls when on the ground.
			// A combination of this hack and a new AdventureSettings flag FINALLY
			// fixes spectator flight controls. Thank @robske110 for this hack.
			$this->teleport($this->temporalVector->setComponents($this->x, $this->y + 0.1, $this->z));
		}else{
			$this->keepMovement = $this->allowMovementCheats;
			$this->checkGroundState(0, 0, 0, 0, 0, 0);
			if($this->isSurvival()){
				$this->setFlying(false);
			}
			$this->spawnToAll();
		}

		$this->namedtag->playerGameType = new IntTag("playerGameType", $this->gamemode);
		if(!$client){ //Gamemode changed by server, do not send for client changes
			$this->sendGamemode();
		}else{
			Command::broadcastCommandMessage($this, new TranslationContainer("commands.gamemode.success.self", [Server::getGamemodeString($gm)]));
		}

		$this->sendSettings();
		if($this->gamemode === Player::SPECTATOR){
			$pk = new ContainerSetContentPacket();
			$pk->windowid = ContainerSetContentPacket::SPECIAL_CREATIVE;
			$pk->targetEid = $this->id;
			$this->dataPacket($pk);
		}else{
			$pk = new ContainerSetContentPacket();
			$pk->windowid = ContainerSetContentPacket::SPECIAL_CREATIVE;
			$pk->targetEid = $this->id;
			$pk->slots = array_merge(Item::getCreativeItems(), $this->personalCreativeItems);
			$this->dataPacket($pk);
		}

		return true;
	}

	/**
	 * @internal
	 * Sends the player's gamemode to the client.
	 */
	public function sendGamemode(){
		$pk = new SetPlayerGameTypePacket();
		$pk->gamemode = Player::getClientFriendlyGamemode($this->gamemode);
		$this->dataPacket($pk);
	}

	/**
	 * Sends all the option flags
	 *
	 * @return void
	 */
	public function sendSettings(){
		$pk = new AdventureSettingsPacket();
		$pk->flags = 0;
		$pk->worldImmutable = $this->isSpectator();
		$pk->noPvp = $this->isSpectator();
		$pk->autoJump = $this->autoJump;
		$pk->allowFlight = $this->allowFlight;
		$pk->noClip = $this->isSpectator();
		$pk->worldBuilder = !($this->isAdventure());
		$pk->isFlying = $this->flying;
		$pk->userPermission = ($this->isOp() ? AdventureSettingsPacket::PERMISSION_OPERATOR : AdventureSettingsPacket::PERMISSION_NORMAL);
		$this->dataPacket($pk);
	}

	/**
	 * @return bool
	 */
	public function isSurvival() : bool{
		return ($this->gamemode & 0x01) === 0;
	}

	/**
	 * @return bool
	 */
	public function isCreative() : bool{
		return ($this->gamemode & 0x01) > 0;
	}

	/**
	 * @return bool
	 */
	public function isSpectator() : bool{
		return $this->gamemode === 3;
	}

	/**
	 * NOTE: Because Adventure and Spectator Mode share some similar behaviour, this method will also return true if the player is
	 * in Spectator Mode. Supply the $literal parameter as true to force a literal Adventure Mode check.
	 *
	 * @param bool $literal whether a literal check should be performed
	 */
	public function isAdventure(bool $literal = false) : bool{
		if($literal){
			return $this->gamemode === Player::ADVENTURE;
		}else{
			return ($this->gamemode & 0x02) > 0;
		}
	}

	/**
	 * @return bool
	 */
	public function isFireProof() : bool{
		return $this->isCreative();
	}

	/**
	 * @return array
	 */
	public function getDrops(){
		if(!$this->isCreative()){
			return parent::getDrops();
		}

		return [];
	}

	/**
	 * @param int	 $id
	 * @param int	 $type
	 * @param mixed $value
	 *
	 * @return bool
	 */
	public function setDataProperty($id, $type, $value){
		if(parent::setDataProperty($id, $type, $value)){
			$this->sendData($this, [$id => $this->dataProperties[$id]]);
			return true;
		}

		return false;
	}

	/**
	 * @param $movX
	 * @param $movY
	 * @param $movZ
	 * @param $dx
	 * @param $dy
	 * @param $dz
	 */
	public function checkGroundState($movX, $movY, $movZ, $dx, $dy, $dz){
		if($this->isSpectator()){
			$this->onGround = false;
		}else{
			$bb = clone $this->boundingBox;
			$bb->minY = $this->y - 0.2;
			$bb->maxY = $this->y + 0.2;
			$bb = $bb->addCoord(-$dx, -$dy, -$dz);

			$this->onGround = $this->isCollided = count($this->getLevel()->getCollisionBlocks($bb, true)) > 0;
		}
	}

	public function canBeMovedByCurrents() : bool{
		return false; //currently has no server-side movement
	}

	public function startFishing(): void{
		$this->server->getPluginManager()->callEvent($event = new PlayerUseFishingRodEvent($this, PlayerUseFishingRodEvent::ACTION_START_FISHING));
		if($event->isCancelled()){
			return;
		}

		$hook = new FishingHook($this->level, Entity::createBaseNBT($this->add(0, $this->getEyeHeight(), 0), new Vector3(0, 0, 0), 0, 0), $this);

		$hook->setMotion($this->getDirectionVector()->normalize()->multiply(1));

		$this->setFishingHook($hook);
		$hook->handleHookCasting($hook->motionX, $hook->motionY, $hook->motionZ, 0.75, 1);

		$this->level->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_THROW, 0, 0x13f); //Yay! Magic numbers
		$hook->spawnToAll();

		/*$f = 0.9;
		$nbt = Entity::createBaseNBT(
			$this->add(0, $this->getEyeHeight(), 0),
			new Vector3(
					-sin(deg2rad($this->yaw)) * cos(deg2rad($this->pitch)) * $f * $f,
					-sin(deg2rad($this->pitch)) * $f * $f,
					cos(deg2rad($this->yaw)) * cos(deg2rad($this->pitch)) * $f * $f
			),
			$this->yaw,
			$this->pitch
		);
		$fishingHook = new FishingHook($this->getLevel(), $nbt, $this);
		$this->linkHookToPlayer($fishingHook);

		$fishingHook->spawnToAll();
		$this->getLevel()->addSound(new LaunchSound($this), $this->getViewers());*/
	}

	public function stopFishing(): void{
		$this->server->getPluginManager()->callEvent($event = new PlayerUseFishingRodEvent($this, PlayerUseFishingRodEvent::ACTION_STOP_FISHING));
		if($event->isCancelled()){
			return;
		}
		
		$damage = $this->getFishingHook()->handleHookRetraction();

		if($this->isSurvival() and $damage !== 0){
			$itemHook = $this->getInventory()->getItemInHand();

			if($itemHook->isUnbreakable()){
				return;
			}
	
			$unbreakingl = $itemHook->getEnchantmentLevel(Enchantment::TYPE_MINING_DURABILITY);
			$unbreakingl = $unbreakingl > 3 ? 3 : $unbreakingl;
			if(mt_rand(1, $unbreakingl + 1) !== 1){
				return;
			}

			$itemHook->setDamage($itemHook->getDamage() + $damage);
			$this->getInventory()->setItemInHand($itemHook);
		}
		//$this->unlinkHookFromPlayer();
	}

	protected function checkNearEntities(){
		foreach($this->getLevel()->getNearbyEntities($this->boundingBox->expandedCopy(1, 0.5, 1), $this) as $entity){
			$entity->scheduleUpdate();

			if(!$entity->isAlive()){
				continue;
			}

			if($entity instanceof Arrow and $entity->hadCollision){
				$item = Item::get(Item::ARROW, $entity->getPotionId(), 1);

				$add = false;
				if(!$this->server->allowInventoryCheats and !$this->isCreative()){
					if(!$this->getFloatingInventory()->canAddItem($item) or !$this->inventory->canAddItem($item)){
						//The item is added to the floating inventory to allow client to handle the pickup
						//We have to also check if it can be added to the real inventory before sending packets.
						continue;
					}
					$add = true;
				}

				$this->server->getPluginManager()->callEvent($ev = new InventoryPickupArrowEvent($this->inventory, $entity));
				if($entity->getBow() !== null and $entity->getBow()->hasEnchantment(Enchantment::TYPE_BOW_INFINITY))
					$ev->setCancelled(true);
				if($ev->isCancelled()){
					continue;
				}

				$pk = new TakeItemEntityPacket();
				$pk->eid = $this->id;
				$pk->target = $entity->getId();
				$this->server->broadcastPacket($entity->getViewers(), $pk);

				if($add){
					$this->getFloatingInventory()->addItem(clone $item);
				}
				$entity->close();
			}elseif($entity instanceof DroppedItem){
				if($entity->getPickupDelay() <= 0){
					$item = $entity->getItem();

					if($item instanceof Item){
						$add = false;
						if(!$this->isCreative()){
							if(!$this->inventory->canAddItem($item)){
								continue;
							}
							$add = true;
						}

						$this->server->getPluginManager()->callEvent($ev = new InventoryPickupItemEvent($this->inventory, $entity));
						if($ev->isCancelled()){
							continue;
						}

						switch($item->getId()){
							case Item::WOOD:
								$this->awardAchievement("mineWood");

								break;
							case Item::DIAMOND:
								$this->awardAchievement("diamond");
								break;
						}

						$pk = new TakeItemEntityPacket();
						$pk->eid = $this->id;
						$pk->target = $entity->getId();
						$this->server->broadcastPacket($entity->getViewers(), $pk);

						if($add){
							$this->getInventory()->addItem(clone $item);
						}
						$entity->close();
					}
				}
			}
		}
	}

	protected function handleMovement(Vector3 $newPos) : void{
		$this->moveRateLimit--;
		if($this->moveRateLimit < 0){
			return;
		}

		$oldPos = $this->asLocation();
		$distanceSquared = $newPos->distanceSquared($oldPos);

		$revert = false;

			if($distanceSquared > 100){
			//TODO: this is probably too big if we process every movement
			/* !!! BEWARE YE WHO ENTER HERE !!!
			 *
			 * This is NOT an anti-cheat check. It is a safety check.
			 * Without it hackers can teleport with freedom on their own and cause lots of undesirable behaviour, like
			 * freezes, lag spikes and memory exhaustion due to sync chunk loading and collision checks across large distances.
			 * Not only that, but high-latency players can trigger such behaviour innocently.
			 *
			 * If you must tamper with this code, be aware that this can cause very nasty results. Do not waste our time
			 * asking for help if you suffer the consequences of messing with this.
			 */
			$this->server->getLogger()->debug($this->getName() . " moved too fast, reverting movement");
			$this->server->getLogger()->debug("Old position: " . $this->asVector3() . ", new position: " . $newPos);
			$revert = true;
		}elseif(!$this->getLevel()->isInLoadedTerrain($newPos) or !$this->getLevel()->isChunkGenerated($newPos->getFloorX() >> 4, $newPos->getFloorZ() >> 4)){
			$revert = true;
			$this->nextChunkOrderRun = 0;
		}

		if(!$revert and $distanceSquared != 0){
			$dx = $newPos->x - $this->x;
			$dy = $newPos->y - $this->y;
			$dz = $newPos->z - $this->z;

			//the client likes to clip into blocks like stairs, but we do full server-side prediction of that without
			//help from the client's position changes, so we deduct the expected clip height from the moved distance.
			$expectedClipDistance = $this->ySize * (1 - self::STEP_CLIP_MULTIPLIER);
			$dy -= $expectedClipDistance;
			$this->move($dx, $dy, $dz);

			$diff = $this->distanceSquared($newPos);

			//TODO: Explore lowering this threshold now that stairs work properly.
			if($this->isSurvival() and $diff > 0.0625){
				$ev = new PlayerIllegalMoveEvent($this, $newPos, new Vector3($this->lastX, $this->lastY, $this->lastZ));
				$ev->setCancelled($this->allowMovementCheats);

				$this->server->getPluginManager()->callEvent($ev);

				if(!$ev->isCancelled()){
					$revert = true;
					$this->server->getLogger()->debug($this->getServer()->getLanguage()->translateString("pocketmine.player.invalidMove", [$this->getName()]));
					$this->server->getLogger()->debug("Old position: " . $this->asVector3() . ", new position: " . $newPos . ", expected clip distance: $expectedClipDistance");
				}
			}

			if($diff > 0 and !$revert){
				$this->setPosition($newPos);
			}
		}

		if($revert){
			$this->revertMovement($oldPos);
		}
	}

	/**
	 * Fires movement events and synchronizes player movement, every tick.
	 */
	protected function processMostRecentMovements() : void{
		$now = microtime(true);
		$multiplier = $this->lastMovementProcess !== null ? ($now - $this->lastMovementProcess) * 20 : 1;
		$exceededRateLimit = $this->moveRateLimit < 0;
		$this->moveRateLimit = min(self::MOVE_BACKLOG_SIZE, max(0, $this->moveRateLimit) + self::MOVES_PER_TICK * $multiplier);
		$this->lastMovementProcess = $now;

		$from = new Location($this->lastX, $this->lastY, $this->lastZ, $this->lastYaw, $this->lastPitch, $this->getLevel());
		$to = $this->getLocation();

		$delta = (($this->lastX - $to->x) ** 2) + (($this->lastY - $to->y) ** 2) + (($this->lastZ - $to->z) ** 2);
		$deltaAngle = abs($this->lastYaw - $to->yaw) + abs($this->lastPitch - $to->pitch);

		if($delta > 0.0001 or $deltaAngle > 1.0){
			$ev = new PlayerMoveEvent($this, $from, $to);
			$this->server->getPluginManager()->callEvent($ev);

			if($ev->isCancelled()){
				$this->revertMovement($from);
				return;
			}

			if($this->server->netherEnabled){
				if($this->isInsideOfPortal() and $this->server->getTick() >= $this->portalDelay){
					if($this->portalTime == 0){
						$this->portalTime = $this->server->getTick();
					}
				}elseif(!$this->isInsideOfPortal()){
					$this->portalDelay = 0;
					$this->portalTime = 0;
				}
			}

			if($to->distanceSquared($ev->getTo()) > 0.01){ //If plugins modify the destination
				$this->teleport($ev->getTo());
				return;
			}

			$this->lastX = $to->x;
			$this->lastY = $to->y;
			$this->lastZ = $to->z;

			$this->lastYaw = $to->yaw;
			$this->lastPitch = $to->pitch;
			$this->broadcastMovement();

			$distance = sqrt((($from->x - $to->x) ** 2) + (($from->z - $to->z) ** 2));
			//TODO: check swimming (adds 0.015 exhaustion in MCPE)
			if($this->isSprinting()){
				$this->exhaust(0.1 * $distance, PlayerExhaustEvent::CAUSE_SPRINTING);
			}else{
				$this->exhaust(0.01 * $distance, PlayerExhaustEvent::CAUSE_WALKING);
			}

			if($this->fishingHook instanceof FishingHook){
				if($this->distance($this->fishingHook) > 33 or $this->inventory->getItemInHand()->getId() !== Item::FISHING_ROD){
					$this->setFishingHook(null);
				}
			}

			if($this->nextChunkOrderRun > 20){
				$this->nextChunkOrderRun = 20;
			}
		}

		if($exceededRateLimit){ //client and server positions will be out of sync if this happens
			$this->server->getLogger()->debug("Player " . $this->getName() . " exceeded movement rate limit, forcing to last accepted position");
			$this->sendPosition($this, $this->yaw, $this->pitch, MovePlayerPacket::MODE_RESET);
		}
	}

	protected function revertMovement(Location $from) : void{
		$this->setPosition($from);
		$this->sendPosition($from, $from->yaw, $from->pitch, MovePlayerPacket::MODE_RESET);
	}

	public function fall($fallDistance) : void{
		if(!$this->flying){
			parent::fall($fallDistance);
		}
	}

	public function jump() : void{
		$this->server->getPluginManager()->callEvent(new PlayerJumpEvent($this));
		parent::jump();
	}

	public function setMotion(Vector3 $motion, bool $update = true){
		if(parent::setMotion($motion, $update)){
			$this->broadcastMotion();
			$pk = new SetEntityMotionPacket();
			$pk->eid = $this->id;
			$pk->motionX = $motion->x;
			$pk->motionY = $motion->y;
			$pk->motionZ = $motion->z;
			$this->dataPacket($pk);

			return true;
		}
		return false;
	}


	public function updateMovement(bool $teleport = false): void{

	}

	protected function tryChangeMovement(): void{

	}

	public int $foodTick = 0;

	public int $starvationTick = 0;

	public int $foodUsageTime = 0;

	/**
	 * @return void
	 */
	public function updateExperience(): void{
		$pk = new UpdateAttributesPacket();
		$pk->entityId = $this->id;
		$pk->entries = [
			$this->attributeMap->getAttribute(Attribute::EXPERIENCE),
			$this->attributeMap->getAttribute(Attribute::EXPERIENCE_LEVEL)
		];
		$this->dataPacket($pk);
	}

	public function onUpdate(int $currentTick): bool{
		if(!$this->spawned or $this->closed){
			return false;
		}

		$tickDiff = $currentTick - $this->lastUpdate;

		if($tickDiff <= 0){
			return true;
		}

		$this->messageCounter = 2;

		$this->lastUpdate = $currentTick;

		$this->sendAttributes();

		if(!$this->isAlive() and $this->spawned){
			$this->deadTicks += $tickDiff;
			if($this->deadTicks >= $this->maxDeadTicks){
				$this->despawnFromAll();
			}
			return true;
		}

		$this->timings->startTiming();

		if($this->spawned){
			if($this->server->netherEnabled){
				if(($this->isCreative() or $this->isSurvival() and $this->server->getTick() - $this->portalTime >= 80) and $this->portalTime > 0){
					$netherLevel = null;
					if($this->server->isLevelLoaded($this->server->netherName) or $this->server->loadLevel($this->server->netherName)){
						$netherLevel = $this->server->getLevelByName($this->server->netherName);
					}

					if($netherLevel instanceof Level){
						$level = $this->getLevel() !== $netherLevel ? $netherLevel : $this->server->getDefaultLevel();

						$distance = -1;
						$currentPortal = null;
						foreach($this->chunk->getNetherPortals() as $portal){
							if($distance === -1 or $portal->distance($this) < $distance){
								$distance = $portal->distance($this);
								$currentPortal = $portal;
							}
						}

						if($currentPortal === null){
							$currentPortal = NetherPortal::create($this);
						}

						$event = new PlayerUsePortalEvent($this, $this->getLevel(), $level, $currentPortal);
						$this->server->getPluginManager()->callEvent($event);
						if(!$event->isCancelled()){
							$this->portal = $currentPortal;
							$this->portalDelay = $this->server->getTick() + 20 * 60 * 5;
							$this->awaitingTeleport = true;

							if($currentPortal->hasWhereToBuild()){
								$x = $currentPortal->getWhereToBuild()->x;
								$z = $currentPortal->getWhereToBuild()->z;
							}else{
								if($level === $netherLevel){
									$x = floor($this->x / 8);
									$z = floor($this->z / 8);
								}else{
									$x = $this->x * 8;
									$z = $this->z * 8;
								}
							}
							
							if(isset($level->getChunks()[Level::chunkHash((int)($x) >> 4, (int)($z) >> 4)])){
								$this->teleportThroughPortal();
							}else{
								$playerId = spl_object_id($this);
								$level->getThreadedProvider()->requestLoadChunk((int)($x) >> 4, (int)($z) >> 4, function() use ($playerId): void{
									Server::getInstance()->getPlayerByHash($playerId)->teleportThroughPortal();
								});
							}
						}
						$this->portalTime = 0;
					}
				}
			}

			if($this->server->enderEnabled){
				if($this->isInsideOfEndPortal()){
					$enderLevel = null;
					if($this->server->isLevelLoaded($this->server->enderName) or $this->server->loadLevel($this->server->enderName)){
						$enderLevel = $this->server->getLevelByName($this->server->enderName);
					}

					if($enderLevel instanceof Level){
						if($this->getLevel() !== $enderLevel){
							$event = new PlayerUsePortalEvent($this, $this->getLevel(), $enderLevel);
						}else{
							$event = new PlayerUsePortalEvent($this, $this->getLevel(), $this->server->getDefaultLevel());
						}
						$this->server->getPluginManager()->callEvent($event);
						if(!$event->isCancelled()){
							if($event->getTargetLevel() === $enderLevel){
								Ender::spawnPlatform($enderLevel);
							}
							$this->teleport($event->getTargetLevel()->getSafeSpawn());
						}
					}
				}elseif($this->isInsideOfEndGateway()){
					if($this->getLevel()->getDimension() === Level::DIMENSION_END){
						Ender::spawnPlatform($this->getLevel());
						$this->teleport($this->getLevel()->getSafeSpawn());
					}
				}
			}

			Timings::$playerVisibilitySystem->startTiming();
			foreach($this->getViewers() as $hasPlayer){
				$targetPlayer = $this;
				$viewer = $hasPlayer;
				$viewerName = $viewer->getName();
				
				$canSee = $this->canSeePlayer($viewer, $targetPlayer);
				if(!isset($this->visibilityStates[$viewerName])) {
					$this->visibilityStates[$viewerName] = null;
				}
				if($this->visibilityStates[$viewerName] !== $canSee){
					$this->visibilityStates[$viewerName] = $canSee;
					if($canSee){
						$this->removeFloatingText($viewer);
						$pk = new AddPlayerPacket();
						$pk->uuid = $this->getUniqueId();
						$pk->username = $this->getName();
						$pk->eid = $this->getId();
						$pk->x = $this->x;
						$pk->y = $this->y;
						$pk->z = $this->z;
						$pk->speedX = $this->motionX;
						$pk->speedY = $this->motionY;
						$pk->speedZ = $this->motionZ;
						$pk->yaw = $this->yaw;
						$pk->pitch = $this->pitch;
						$pk->item = $this->getInventory()->getItemInHand();
						$pk->metadata = $this->dataProperties;
						$viewer->dataPacket($pk);
						$this->sendLinkedData();
						$this->inventory->sendArmorContents($viewer);
						$this->offhandInventory->sendContents($viewer);
					}else{
						if(!$this->isInvisible()){
						  $this->showFloatingText($viewer);
						}
						$pk = new RemoveEntityPacket();
						$pk->eid = $this->getId();
						$viewer->dataPacket($pk);
					}
				}

				if(!$canSee) {
          $viewerName = $viewer->getName();
					if(isset($this->floatingTexts[$viewerName])){
						$floatingText = $this->floatingTexts[$viewerName];
						$pk = new MoveEntityPacket();
						$pk->eid = $floatingText->getId();
						$pk->x = $this->x;
						$pk->y = $this->y + $this->getEyeHeight() + 0.2;
						$pk->z = $this->z;
						$pk->yaw = 0;
						$pk->headYaw = 0;
						$pk->pitch = 0;
						$viewer->dataPacket($pk);
					}
        }
		  }
			Timings::$playerVisibilitySystem->stopTiming();

			$this->processMostRecentMovements();
			if($this->closed){
				return false;
			}
			$this->motionX = $this->motionY = $this->motionZ = 0; //TODO: HACK! (Fixes player knockback being messed up)
			if($this->onGround){
				$this->inAirTicks = 0;
			}else{
				$this->inAirTicks += $tickDiff;
			}

			Timings::$timerEntityBaseTick->startTiming();
			$this->entityBaseTick($tickDiff);
			Timings::$timerEntityBaseTick->stopTiming();

			if(!$this->isSpectator() and $this->isAlive()){
				Timings::$playerCheckNearEntitiesTimer->startTiming();
				$this->checkNearEntities();
				Timings::$playerCheckNearEntitiesTimer->stopTiming();
			}

			if($this->isOnFire() or $this->lastUpdate % 10 == 0){
				if($this->isCreative() and !$this->isInsideOfFire()){
					$this->extinguish();
				}elseif($this->getLevel() instanceof Level and $this->getLevel()->getWeather()->isRainy()){
					if($this->getLevel()->canBlockSeeSky($this)){
						$this->extinguish();
					}
				}
			}

			if($this->getServer()->getTick() % 10 === 0){
				$this->checkIsLookingAtEndermanHead();
			}

			if($this->getTransactionQueue() !== null){
				try{
					$this->getTransactionQueue()->execute();
				}catch(\Throwable $e){
					$this->server->getLogger()->critical("TransactionQueue of player ".$this->getName()."cannot be executed: ".$e->getMessage());
					$this->server->getLogger()->logException($e);
				}
			}
		}

		$this->timings->stopTiming();

		if(count($this->messageQueue) > 0){
			$pk = new TextPacket();
			$pk->type = TextPacket::TYPE_RAW;
			$pk->message = implode("\n", $this->messageQueue);
			$this->dataPacket($pk);
			$this->messageQueue = [];
		}

		return true;
	}

	private function canSeePlayer(Player $viewer, Player $targetPlayer): bool
	{
		if($viewer->getLevel() !== $targetPlayer->getLevel()){
			return false;
		}

		if($viewer->isSpectator()){
			return true;
		}

		if($targetPlayer->isInvisible()){
			
			return true;
		}
		
		if(($targetBB = $targetPlayer->getBoundingBox()) === null){
			return false;
		}

		$viewerEyePos = $viewer->add(0, $viewer->getEyeHeight(), 0);
		$distance = $viewerEyePos->distance(new Position(($targetBB->minX + $targetBB->maxX) / 2, $targetBB->minY - 1, ($targetBB->minZ + $targetBB->maxZ) / 2, $this->level));
		if($distance > 64){
			return false;
		}

		return $this->hasLineOfSightToBB($viewerEyePos, $targetBB, $viewer->getLevel());
	}

	private function hasLineOfSightToBB(Vector3 $start, AxisAlignedBB $targetBB, Level $level): bool
	{
		$corners = [
			new Vector3($targetBB->minX, $targetBB->minY, $targetBB->minZ),
			new Vector3($targetBB->minX, $targetBB->minY, $targetBB->maxZ),
			new Vector3($targetBB->minX, $targetBB->maxY, $targetBB->minZ),
			new Vector3($targetBB->minX, $targetBB->maxY, $targetBB->maxZ),
			new Vector3($targetBB->maxX, $targetBB->minY, $targetBB->minZ),
			new Vector3($targetBB->maxX, $targetBB->minY, $targetBB->maxZ),
			new Vector3($targetBB->maxX, $targetBB->maxY, $targetBB->minZ),
			new Vector3($targetBB->maxX, $targetBB->maxY, $targetBB->maxZ)
		];
		
		foreach($corners as $corner){
			if($this->rayTraceManual($start, $corner, $level)){
				return true;
			}
		}
		
		$center = new Position(($targetBB->minX + $targetBB->maxX) / 2, $targetBB->minY - 1, ($targetBB->minZ + $targetBB->maxZ) / 2, $this->level);
		if($this->rayTraceManual($start, $center, $level)) {
			return true;
		}
		
		return false;
	}

	private function rayTraceManual(Vector3 $start, Vector3 $end, Level $level): bool
	{
    $direction = $end->subtract($start);
    $distance = $start->distance($end);
    
    if($distance < 0.001){
      return true;
    }
    
    $normalizedDirection = $direction->normalize();
    $step = 0.5;
    $steps = ceil($distance / $step);
    
    if($steps < 1){
      $steps = 1;
    }
    
    for($i = 1; $i < $steps; $i++){
			$checkPos = $start->add($normalizedDirection->multiply($i * $step));
			$block = $level->getBlock($checkPos);
			if($block->getId() !== 0 and $block->isSolid() and !$block->isTransparent()) {
				return false;
			}
    }
    
    return true;
  }

	private function showFloatingText(Player $viewer): void
	{
		$viewerName = $viewer->getName();
		
		if(isset($this->floatingTexts[$viewerName])){
			$this->removeFloatingText($viewer);
		}
		
		$position = new Position(
			$this->x,
			$this->y + $this->getEyeHeight() - 0.2,
			$this->z,
			$this->getLevel()
		);
		$floatingText = new FloatingTextParticle($position, "", $this->getNameTag());
		$floatingText->spawnTo($viewer);
		$this->floatingTexts[$viewerName] = $floatingText;
	}

	private function removeFloatingText(Player $viewer): void
	{
		$viewerName = $viewer->getName();
		if(isset($this->floatingTexts[$viewerName])){
			$this->floatingTexts[$viewerName]->despawnFrom($viewer);
			unset($this->floatingTexts[$viewerName]);
		}
	}

	private function cleanupFloatingTexts(): void
	{
		foreach($this->floatingTexts as $viewerName => $floatingText) {
			$viewer = $this->getServer()->getPlayerExact($viewerName);
			if($viewer instanceof Player) {
				$floatingText->despawnFrom($viewer);
			}
		}
		$this->floatingTexts = [];
	}

	public function teleportThroughPortal(){
		$portal = $this->portal->getLinkedPortal();
		//var_dump($portal !== null);
		if($portal === null){
			$portal = $this->portal->buildPortalInOppositeLevel();
		}
		$this->teleport($portal->getCenter());
	}

	protected function doAirSupplyTick(int $tickDiff){
		if(($respirationLevel = $this->getInventory()->getHelmet()->getEnchantmentLevel(Enchantment::TYPE_WATER_BREATHING)) <= 0 or
			lcg_value() <= (1 / ($respirationLevel + 1))
		){
			$ticks = $this->getAirSupplyTicks() - $tickDiff;

			if($ticks <= -20){
				$this->setAirSupplyTicks(0);
				$this->onAirExpired();
			}else{
				$this->setAirSupplyTicks($ticks);
			}
		}
	}

	public function doFoodTick($tickDiff = 1){
		if($this->isSurvival()){
			parent::doFoodTick($tickDiff);
		}
	}

	public function exhaust(float $amount, int $cause = PlayerExhaustEvent::CAUSE_CUSTOM) : float{
		if($this->isSurvival()){
			return parent::exhaust($amount, $cause);
		}

		return 0.0;
	}

	public function isHungry() : bool{
		return $this->isSurvival() and parent::isHungry();
	}

	/**
	 * @return void
	 */
	public function checkNetwork(){
		if(!$this->isOnline()){
			return;
		}

		if($this->nextChunkOrderRun !== PHP_INT_MAX and $this->nextChunkOrderRun-- <= 0){
			$this->nextChunkOrderRun = PHP_INT_MAX;
			$this->orderChunks();
		}

		if(count($this->loadQueue) > 0){
			$this->sendNextChunk();
		}

		if(count($this->batchedPackets) > 0){
			$this->server->batchPackets([$this], $this->batchedPackets, false);
			$this->batchedPackets = [];
		}
	}

	/**
	 * Returns whether the player can interact with the specified position. This checks distance and direction.
	 *
	 * @param float	 $maxDiff defaults to half of the 3D diagonal width of a block
	 */
	public function canInteract(Vector3 $pos, float $maxDistance, float $maxDiff = M_SQRT3 / 2){
		$eyePos = $this->getPosition()->add(0, $this->getEyeHeight(), 0);
		if($eyePos->distanceSquared($pos) > $maxDistance ** 2){
			return false;
		}

		$dV = $this->getDirectionVector();
		$eyeDot = $dV->dot($eyePos);
		$targetDot = $dV->dot($pos);
		return ($targetDot - $eyeDot) >= -$maxDiff;
	}

	protected function initHumanData() : void{
		$this->setNameTag($this->username);
	}

	protected function initEntity(): void{
		parent::initEntity();
		$this->addDefaultWindows();
	}

	/**
	 * @return void
	 */
	public function sendPlayStatus(int $status, bool $immediate = false){
		$pk = new PlayStatusPacket();
		$pk->status = $status;
		$this->dataPacket($pk, false, $immediate);
	}

	public function clearCreativeItems(){
		$this->personalCreativeItems = [];
	}

	/**
	 * @return array
	 */
	public function getCreativeItems() : array{
		return $this->personalCreativeItems;
	}

	/**
	 * @param Item $item
	 */
	public function addCreativeItem(Item $item){
		$this->personalCreativeItems[] = Item::get($item->getId(), $item->getDamage());
	}

	/**
	 * @param Item $item
	 */
	public function removeCreativeItem(Item $item){
		$index = $this->getCreativeItemIndex($item);
		if($index !== -1){
			unset($this->personalCreativeItems[$index]);
		}
	}

	/**
	 * @param Item $item
	 *
	 * @return int
	 */
	public function getCreativeItemIndex(Item $item) : int{
		foreach($this->personalCreativeItems as $i => $d){
			if($item->equals($d, !$item->isTool())){
				return $i;
			}
		}

		return -1;
	}

	protected function processLogin(){
		if(!$this->server->isWhitelisted($this->getLowerCaseName())){
			$this->close($this->getLeaveMessage(), "На сервере проходят технические работы!");

			return;
		}elseif($this->isBanned() or $this->server->getIPBans()->isBanned($this->getAddress()) or $this->server->getCIDBans()->isBanned($this->randomClientId)){
			$this->close($this->getLeaveMessage(), TextFormat::RED . "Вы забанены");

			return;
		}

		foreach($this->server->getOnlinePlayers() as $p){
			if($p !== $this and ($p->iusername === $this->iusername or $this->getUniqueId()->equals($p->getUniqueId()))){
				$this->close($this->getLeaveMessage(), "Игрок с данным ником уже играет, смените ник!");
				return;
			}
		}

		if ($this->loggedIn) {
			$this->server->getNetwork()->blockAddress($this->getAddress(), 1203);

			return;
		}

		$this->namedtag = $this->server->getOfflinePlayerData($this->username);
		$this->playedBefore = ($this->namedtag["lastPlayed"] - $this->namedtag["firstPlayed"]) > 1;
		if(!isset($this->namedtag->NameTag)){
			$this->namedtag->NameTag = new StringTag("NameTag", $this->username);
		}else{
			$this->namedtag["NameTag"] = $this->username;
		}

		$this->gamemode = $this->namedtag["playerGameType"] & 0x03;
		if($this->server->getForceGamemode()){
			$this->gamemode = $this->server->getGamemode();
			$this->namedtag->playerGameType = new IntTag("playerGameType", $this->gamemode);
		}

		$this->allowFlight = $this->isCreative();
		$this->keepMovement = $this->isSpectator() || $this->allowMovementCheats();

		if(($level = $this->server->getLevelByName($this->namedtag["Level"])) === null){
			$this->setLevel($this->server->getDefaultLevel());
			$this->namedtag["Pos"] = new ListTag("Pos", [
				new DoubleTag("", $this->getLevel()->getSafeSpawn()->x),
				new DoubleTag("", $this->getLevel()->getSafeSpawn()->y),
				new DoubleTag("", $this->getLevel()->getSafeSpawn()->z)
			]);
			$this->namedtag["Level"] = $this->getLevel()->getFolderName();
		}else{
			$this->setLevel($level);
		}

		if(!($this->namedtag instanceof CompoundTag)){
			$this->close($this->getLeaveMessage(), "Некорректно переданы данные игрока!");

			return;
		}

		$this->achievements = [];

		/** @var ByteTag $achievement */
		foreach($this->namedtag->Achievements as $achievement){
			$this->achievements[$achievement->getName()] = $achievement->getValue() > 0 ? true : false;
		}

		$this->sendPlayStatus(PlayStatusPacket::LOGIN_SUCCESS);
		$this->loggedIn = true;

		$pk = new ResourcePacksInfoPacket();
		$manager = $this->server->getResourceManager();
		$pk->resourcePackEntries = $manager->getResourceStack();
		$pk->mustAccept = $manager->resourcePacksRequired();
		$this->dataPacket($pk);
		$this->resourcePacksInfoSend = true;
	}

	protected function completeLoginSequence(){
		if(!$this->isConnected()){
			return;
		}

		if($this->loginStatus === self::STATUS_LOGINED){
			$this->close("", "Недействительный сеанс. Причина: Не удалось проверить подпись.");
			$this->server->getNetwork()->blockAddress($this->getAddress(), 30000);
			return;
		}
		$this->loginStatus = self::STATUS_LOGINED;

		parent::__construct($this->getLevel(), $this->namedtag);

		if(!$this->hasValidSpawnPosition()){
			if(isset($this->namedtag->SpawnLevel) and ($level = $this->server->getLevelByName($this->namedtag["SpawnLevel"])) instanceof Level){
				$this->spawnPosition = new Position($this->namedtag["SpawnX"], $this->namedtag["SpawnY"], $this->namedtag["SpawnZ"], $level);
			}else{
				$this->spawnPosition = $this->getLevel()->getSafeSpawn();
			}
		}

		$spawnPosition = $this->getSpawn();

		$pk = new StartGamePacket();
		$pk->entityUniqueId = $this->id;
		$pk->entityRuntimeId = $this->id;
		$pk->playerGamemode = Player::getClientFriendlyGamemode($this->gamemode);
		$pk->x = $this->x;
		$pk->y = $this->y + $this->baseOffset;
		$pk->z = $this->z;
		$pk->pitch = $this->pitch;
		$pk->yaw = $this->yaw;
		$pk->seed = -1;
		$pk->dimension = $this->getLevel()->getDimension();
		$pk->worldGamemode = Player::getClientFriendlyGamemode($this->server->getGamemode());
		$pk->difficulty = $this->server->getDifficulty();
		$pk->spawnX = $spawnPosition->getFloorX();
		$pk->spawnY = $spawnPosition->getFloorY();
		$pk->spawnZ = $spawnPosition->getFloorZ();
		$pk->hasAchievementsDisabled = true;
		$pk->dayCycleStopTime = -1; //TODO: implement this properly
		$pk->eduMode = false;
		$pk->rainLevel = 0; //TODO: implement these properly
		$pk->lightningLevel = 0;
		$pk->commandsEnabled = true;
		$pk->levelId = $this->getLevel()->getId();
		$pk->worldName = $this->server->getMotd();
		$this->dataPacket($pk);

		$this->server->getPluginManager()->callEvent($ev = new PlayerLoginEvent($this, "Plugin reason"));
		if($ev->isCancelled()){
			$this->close($this->getLeaveMessage(), $ev->getKickMessage());
			return;
		}

		$this->getLevel()->sendTime($this);

		$this->sendAttributes(true);
		$this->setNameTagVisible(true);
		$this->setNameTagAlwaysVisible(true);
		$this->setCanClimb(true);
		$this->setImmobile(); //disable pre-spawn movement

		$this->server->getLogger()->info($this->getServer()->getLanguage()->translateString("pocketmine.player.logIn", [
			TextFormat::AQUA . $this->username . TextFormat::WHITE,
			$this->ip,
			$this->port,
			TextFormat::GREEN . $this->randomClientId . TextFormat::WHITE,
			$this->getLevel()->getName(),
			round($this->x, 4),
			round($this->y, 4),
			round($this->z, 4)
		]));

		if($this->isOp()){
			$this->setRemoveFormat(false);
		}

		if($this->getUniqueId()->getVersion() !== 3){
			$this->close("", "disconnectionScreen.invalidName", true);
			$this->server->getNetwork()->blockAddress($this->getAddress(), 5);
			return;
		}

		if($this->getPing() < 5){
			$this->close("", "disconnectionScreen.invalidName", true);
			$this->server->getNetwork()->blockAddress($this->getAddress(), 5);
			return;
		}

		if($this->gamemode === Player::SPECTATOR){
			$pk = new ContainerSetContentPacket();
			$pk->windowid = ContainerSetContentPacket::SPECIAL_CREATIVE;
			$pk->targetEid = $this->id;
			$this->dataPacket($pk);
		}else{
			$pk = new ContainerSetContentPacket();
			$pk->windowid = ContainerSetContentPacket::SPECIAL_CREATIVE;
			$pk->targetEid = $this->id;
			$pk->slots = array_merge(Item::getCreativeItems(), $this->personalCreativeItems);
			$this->dataPacket($pk);
		}

		$this->sendCommandData();

		$this->getLevel()->getWeather()->sendWeather($this);

		$this->server->addOnlinePlayer($this);

		foreach($this->server->getOnlinePlayers() as $p){
			if($p !== $this and ($p->iusername === $this->iusername or $this->getUniqueId()->equals($p->getUniqueId()))){
				$this->close($this->getLeaveMessage(), "Игрок с данным ником уже играет, смените ник!");
				return;
			}
		}
	}

	public function getInteractiveTag(){
		return $this->getDataProperty(self::DATA_INTERACTIVE_TAG);
	}

	public function setInteractiveTag(TextContainer $tag){
		$translation = $this->server->getLanguage()->translate($tag);
		if($this->getInteractiveTag() != $translation){
			$this->setDataProperty(
				self::DATA_INTERACTIVE_TAG,
				self::DATA_TYPE_STRING,
				$translation,
			);
		}
	}

	public function removeInteractiveTag(){
		if($this->getInteractiveTag() != null){
			$this->setDataProperty(
				self::DATA_INTERACTIVE_TAG,
				self::DATA_TYPE_STRING,
				null,
			);
		}
	}

	/**
	 * @return mixed
	 */
	public function getProtocol(){
		return $this->protocol;
	}

		/**
		 * Handles a Minecraft packet
		 * TODO: Separate all of this in handlers
		 *
		 * WARNING: Do not use this, it's only for internal use.
		 * Changes to this function won't be recorded on the version.
		 *
		 * @param DataPacket $packet
		 * @return bool|void
		 */
	public function handleDataPacket(DataPacket $packet){
		if(!$this->connected){
			return;
		}

		if ($this->server->getNetwork()->isBlockedAddress($this->getAddress())) {
			return;
		}

		if ($packet::NETWORK_ID !== ProtocolInfo::INTERACT_PACKET) {
			//print_r($packet);//TODO TESTING
		}
				/*if(isset($this->server->getNetwork()->ipSec[$this->getAddress()][$this->getPort()])){
			if(($this->server->getNetwork()->ipSec[$this->getAddress()][$this->getPort()][0] - time()) <= 0){
				$this->server->getNetwork()->ipSec[$this->getAddress()][$this->getPort()] = [time() + 1, 1];
			}
			if(++$this->server->getNetwork()->ipSec[$this->getAddress()][$this->getPort()][1] >= $this->server->getNetwork()->packetLimit){
				$this->server->getNetwork()->blockAddress($this->getAddress(), 4);
				$this->server->getLogger()->notice("The $this->username player exceeded the packet limit (" . $this->server->getNetwork()->packetLimit . ") in one second.");
				return;
			}
		}else{
			$this->server->getNetwork()->ipSec[$this->getAddress()][$this->getPort()] = [time() + 1, 1];
		}*/

		$timings = Timings::getReceiveDataPacketTimings($packet);
		$timings->startTiming();

		$this->server->getPluginManager()->callEvent($ev = new DataPacketReceiveEvent($this, $packet));
		if($ev->isCancelled()){
			$timings->stopTiming();
			return;
		}

		if($this->dataPacketHandler->handle($packet)){
			$timings->stopTiming();
			return;
		}

		switch($packet::NETWORK_ID){
			case ProtocolInfo::MAP_INFO_REQUEST_PACKET:
				/*foreach($this->getInventory()->getContents() as $content){
					if($content instanceof FilledMap){
						if($content->getMapId() === $this->uuid) return $this->dataPacket($content->getSavedData());
					}
				}
				$this->server->getScheduler()->scheduleAsyncTask(new SendMapTask($this, $packet->uuid, get_class($this->level->getProvider()), $this->level->getProvider()->getPath()));*/
				break;
			case ProtocolInfo::LEVEL_SOUND_EVENT_PACKET:
					$this->broadcastPacketToViewers($packet);
					break;
			case ProtocolInfo::CLIENT_TO_SERVER_HANDSHAKE_PACKET:
				if(!$this->awaitingEncryptionHandshake){
					break;
				}
				$this->awaitingEncryptionHandshake = false;

				$this->server->getLogger()->debug("Encryption handshake completed for " . $this->username);

				$this->processLogin();
				break;
			case ProtocolInfo::LOGIN_PACKET:
				if($this->loggedIn){
					break;
				}

				$this->protocol = $packet->protocol;

				if(!in_array($packet->protocol, ProtocolInfo::ACCEPTED_PROTOCOLS)){
					if($packet->protocol < ProtocolInfo::CURRENT_PROTOCOL){
						$message = "disconnectionScreen.outdatedClient";

						$pk = new PlayStatusPacket();
						$pk->status = PlayStatusPacket::LOGIN_FAILED_CLIENT;
						$this->directDataPacket($pk);
					}else{
						$message = "disconnectionScreen.outdatedServer";

						$pk = new PlayStatusPacket();
						$pk->status = PlayStatusPacket::LOGIN_FAILED_SERVER;
						$this->directDataPacket($pk);
					}

					$this->close("", $message, false);

					break;
				}

				if(!self::isValidUserName($packet->username)){
					$this->close("", "disconnectionScreen.invalidName");
					break;
				}

				if($this->getPort() === $this->server->getPort()){
					$this->close("", "disconnectionScreen.invalidClientData");
					break;
				}

				$pk = new PlayStatusPacket();
				$pk->status = PlayStatusPacket::LOGIN_SUCCESS;
				$this->dataPacket($pk);

				$this->username = TextFormat::clean($packet->username);
				$this->displayName = $this->username;
				$this->iusername = strtolower($this->username);
				$this->protocol = $packet->protocol;
				$this->deviceModel = $packet->deviceModel;
				$this->deviceOS = $packet->deviceOS;
				$this->currentInputMode = $packet->currentInputMode;
						$this->defaultInputMode = $packet->defaultInputMode;
				$this->languageCode = $packet->languageCode;
				$this->guiScale = $packet->guiScale;

				$this->clientData = $packet->clientData;

				if(count($this->server->getOnlinePlayers()) >= $this->server->getMaxPlayers() and $this->kick("disconnectionScreen.serverFull", false)){
					break;
				}

				$this->randomClientId = $packet->clientId;

				$this->uuid = UUID::fromString($packet->clientUUID);
				$this->rawUUID = $this->uuid->toBinary();

				if((strlen($packet->skin) != 64 * 64 * 4) and (strlen($packet->skin) != 64 * 32 * 4)){
					$this->close("", "disconnectionScreen.invalidSkin");

					break;
				}

				$this->setSkin($packet->skin, $packet->skinId);

				$this->server->getPluginManager()->callEvent($ev = new PlayerPreLoginEvent($this, "Plugin reason"));
				if($ev->isCancelled()){
					$this->close("", $ev->getKickMessage());

					break;
				}elseif($this->closed){
					break;
				}

				if($this->getDeviceOS() === 1){
					$deviceModel = explode(" ", $this->getDeviceModel());
					if(isset($deviceModel[0])){
						if(strtoupper($deviceModel[0]) !== $deviceModel[0]){
							if(!$this->getServer()->toolboxAllowed){
								$this->close("", "На нашем сервере нельзя использовать ToolBox");
								break;
							}
						}
					}elseif(strlen($this->getDeviceModel()) < 6){
						if(!$this->getServer()->toolboxAllowed){
							$this->close("", "На нашем сервере нельзя использовать ToolBox");
							break;
						}
					}
				}
				$this->server->getLogger()->debug("Checking login JWT for " . $this->getName());
				$this->server->getScheduler()->scheduleAsyncTask(new VerifyLoginTask(
					$packet,
					function(?string $identityPublicKey, ?string $error, bool $signedByMojang): void{
						$this->onVerifyCompleted($identityPublicKey, $error, $signedByMojang);
					}
				));
				break;

			case ProtocolInfo::RESOURCE_PACK_CLIENT_RESPONSE_PACKET:
				if(!$this->resourcePacksInfoSend){
					break;
				}
				switch($packet->status){
					case ResourcePackClientResponsePacket::STATUS_REFUSED:
						$this->close("", $this->server->getLanguage()->translateString("disconnectionScreen.refusedResourcePack"), true);
						break;
					case ResourcePackClientResponsePacket::STATUS_SEND_PACKS:
						if($this->resourcePacksSend){
							break;
						}
						$this->resourcePacksSend = true;
						$manager = $this->server->getResourcePackManager();
						foreach($packet->packIds as $uuid){
							$pack = $manager->getPackById($uuid);
							if(!($pack instanceof ResourcePack)){
								//Client requested a resource pack but we don't have it available on the server
								$this->close("", $this->server->getLanguage()->translateString("disconnectionScreen.unavailableResourcePack"), true);
								$this->server->getLogger()->debug("Got a resource pack request for unknown pack with UUID " . $uuid . ", available packs: " . implode(", ", $manager->getPackIdList()));

								return false;
							}

							$pk = new ResourcePackDataInfoPacket();
							$pk->packId = $pack->getPackId();
							$pk->maxChunkSize = self::RESOURCE_PACK_CHUNK_SIZE;
							$pk->chunkCount = (int) ceil($pack->getPackSize() / $pk->maxChunkSize);
							$pk->compressedPackSize = $pack->getPackSize();
							$pk->sha256 = $pack->getSha256();
							$this->dataPacket($pk);
						}
						break;
					case ResourcePackClientResponsePacket::STATUS_HAVE_ALL_PACKS:
						if($this->loginStatus === self::STATUS_UNDENTIFIED){
							$this->loginStatus = self::STATUS_HAVE_ALL_PACKS;
							$pk = new ResourcePackStackPacket();
							$manager = $this->server->getResourcePackManager();
							$pk->resourcePackStack = $manager->getResourceStack();
							//we don't force here, because it doesn't have user-facing effects
							//but it does have an annoying side-effect when true: it makes
							//the client remove its own non-server-supplied resource packs.
							$pk->mustAccept = false;
							$this->dataPacket($pk);
						}
						break;
					case ResourcePackClientResponsePacket::STATUS_COMPLETED:
						if($this->loginStatus === self::STATUS_HAVE_ALL_PACKS){
							$timings->stopTiming();
							$this->completeLoginSequence();
							return;
						}
						break;
				}
				break;

			case ProtocolInfo::RESOURCE_PACK_CHUNK_REQUEST_PACKET:
				$manager = $this->server->getResourcePackManager();
				$pack = $manager->getPackById($packet->packId);
				if(!($pack instanceof ResourcePack)){
					$this->close("", "disconnectionScreen.resourcePack", true);
					return true;
				}

				$pk = new ResourcePackChunkDataPacket();
				$pk->packId = $pack->getPackId();
				$pk->chunkIndex = $packet->chunkIndex;
				$pk->data = $pack->getPackChunk(self::RESOURCE_PACK_CHUNK_SIZE * $packet->chunkIndex, self::RESOURCE_PACK_CHUNK_SIZE);
				$pk->progress = (self::RESOURCE_PACK_CHUNK_SIZE * $packet->chunkIndex);
				$this->dataPacket($pk);
				break;

			case ProtocolInfo::MOVE_PLAYER_PACKET:
				foreach([$packet->x, $packet->y, $packet->z, $packet->yaw, $packet->bodyYaw, $packet->pitch] as $float){
					if(is_infinite($float) || is_nan($float)){
						$this->server->getLogger()->debug("Invalid movement from " . $this->getName() . ", contains NAN/INF components");
						break;
					}
				}
				$rawPos = new Vector3($packet->x, $packet->y, $packet->z);
				$newPos = $rawPos->round(4)->subtract(0, $this->baseOffset, 0);
				if($this->forceMoveSync !== null and $newPos->distanceSquared($this->forceMoveSync) > 1){	//Tolerate up to 1 block to avoid problems with client-sided physics when spawning in blocks
					$this->sendPosition($this, null, null, MovePlayerPacket::MODE_RESET);
					//$this->server->getLogger()->debug("Got outdated pre-teleport movement from " . $this->getName() . ", received " . $newPos . ", expected " . $this->asVector3());
				}elseif((!$this->isAlive() or !$this->spawned) and $newPos->distanceSquared($this) > 1){//0.01
					$this->sendPosition($this, null, null, MovePlayerPacket::MODE_RESET);
					$this->server->getLogger()->debug("Reverted movement of " . $this->getName() . " due to not alive or not spawned, received " . $newPos . ", locked at " . $this->asVector3());
				}else{
					// Once we get a movement within a reasonable distance, treat it as a teleport ACK and remove position lock
					$this->forceMoveSync = null;

					$packet->yaw = fmod($packet->yaw, 360);
					$packet->pitch = fmod($packet->pitch, 360);

					if($packet->yaw < 0){
						$packet->yaw += 360;
					}

					$this->setRotation($packet->yaw, $packet->pitch);
					$this->handleMovement($newPos);
				}
				break;
			case ProtocolInfo::ADVENTURE_SETTINGS_PACKET:
				//TODO: player abilities, check for other changes
				$isCheater = ($this->allowFlight === false && ($packet->flags >> 9) & 0x01 === 1) || (!$this->isSpectator() && ($packet->flags >> 7) & 0x01 === 1);
				if(($packet->isFlying !== $this->isFlying()) or $isCheater){
					$this->server->getPluginManager()->callEvent($ev = new PlayerToggleFlightEvent($this, $packet->isFlying));
					if($packet->isFlying and !$this->allowFlight){
								$ev->setCancelled();
							}

					if($ev->isCancelled()){
						$this->sendSettings();
					}else{ //don't use setFlying() here, to avoid feedback loops
						$this->flying = $ev->isFlying();
						$this->resetFallDistance();
					}
					break;
				}

				if($packet->noClip and !$this->allowMovementCheats and !$this->isSpectator()){
							$this->kick($this->server->getLanguage()->translateString("kick.reason.cheat", ["%ability.noclip"]));
							break;
						}
				break;
			case ProtocolInfo::MOB_EQUIPMENT_PACKET:
				if($this->spawned === false or !$this->isAlive()){
					break;
				}

				/** @var MobEquipmentPacket $packet */
				if($packet->windowId === 119){ // Offhand
					if($this->offhandInventory !== null){
						$transaction = new BaseTransaction($this->offhandInventory, 0, $packet->item, [], Transaction::TYPE_NORMAL, true);
						$this->getTransactionQueue()->addTransaction($transaction);
					}
					break;
				}


				/**
				 * Handle hotbar slot remapping
				 * This is the only time and place when hotbar mapping should ever be changed.
				 * Changing hotbar slot mapping at will has been deprecated because it causes far too many
				 * issues with Windows 10 Edition Beta.
				 */
				$this->inventory->setHeldItemIndex($packet->selectedSlot, false, $packet->slot);

				$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_ACTION, false);
				break;
			case ProtocolInfo::USE_ITEM_PACKET:
				if($this->spawned === false or !$this->isAlive()){
					break;
				}

				$blockVector = new Vector3($packet->x, $packet->y, $packet->z);

				$this->craftingType = self::CRAFTING_SMALL;
				if($packet->face >= 0 and $packet->face <= 5){ //Use Block, place
					$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_ACTION, false);

					if(!$this->canInteract($blockVector->add(0.5, 0.5, 0.5), 13)){
					}elseif($this->isCreative()){
						$item = $this->inventory->getItemInHand();
						if($this->getLevel()->useItemOn($blockVector, $item, $packet->face, $packet->fx, $packet->fy, $packet->fz, $this)){
							break;
						}
					}elseif(!$this->inventory->getItemInHand()->equals($packet->item, true, false)){
						$this->inventory->sendHeldItem($this);
					}else{
						$item = $this->inventory->getItemInHand();
						$oldItem = clone $item;
						if($this->getLevel()->useItemOn($blockVector, $item, $packet->face, $packet->fx, $packet->fy, $packet->fz, $this)){
							if(!$item->equals($oldItem) or $item->getCount() !== $oldItem->getCount()){
								$this->inventory->setItemInHand($item);
								$this->inventory->sendHeldItem($this->hasSpawned);
							}
							break;
						}
					}

					$this->inventory->sendHeldItem($this);

					if($blockVector->distanceSquared($this) > 10000){
						break;
					}

					$target = $this->getLevel()->getBlock($blockVector);
					$block = $target->getSide($packet->face);

					/** @var Block[] $blocks */
					$blocks = array_merge($target->getAllSides(), $block->getAllSides()); //getAllSides() on each of these will include $target and $block because they are next to each other

					$this->getLevel()->sendBlocks([$this], $blocks, UpdateBlockPacket::FLAG_ALL_PRIORITY);

					break;
				}elseif($packet->face === -1){
					$aimPos = (new Vector3($packet->x / 32768, $packet->y / 32768, $packet->z / 32768))->normalize();
					
					if($this->isCreative()){
						$item = $this->inventory->getItemInHand();
					}elseif(!$this->inventory->getItemInHand()->equals($packet->item)){
						$this->inventory->sendHeldItem($this);
						break;
					}else{
						$item = $this->inventory->getItemInHand();
					}

					$ev = new PlayerInteractEvent($this, $item, $aimPos, $packet->face, PlayerInteractEvent::RIGHT_CLICK_AIR);

					$this->server->getPluginManager()->callEvent($ev);
					if ($this->isSpectator()) {
						$ev->setCancelled();
					}

					if($ev->isCancelled()){
						$this->inventory->sendHeldItem($this);
						break;
					}
					
					$item->useOnAir($this);
					$entity = null;
					$reduceCount = true;

					$nbt = Entity::createBaseNBT(
							$this->add(0, $this->getEyeHeight(), 0),
												new Vector3(
														-sin($this->yaw / 180 * M_PI) * cos($this->pitch / 180 * M_PI),
														-sin($this->pitch / 180 * M_PI),
														cos($this->yaw / 180 * M_PI) * cos($this->pitch / 180 * M_PI)
												),
												$this->yaw,
												$this->pitch
										);
					switch($item->getId()){
						case Item::FISHING_ROD:
							if(!$this->isFishing()){
								$this->startFishing();
							}else{
								$this->stopFishing();
							}

							$reduceCount = false;
							break;
						case Item::SNOWBALL:
							$f = 1.5;
							$entity = Entity::createEntity("Snowball", $this->getLevel(), $nbt, $this);
							$entity->setMotion($entity->getMotion()->multiply($f));
							$this->server->getPluginManager()->callEvent($ev = new ProjectileLaunchEvent($entity));
							if($ev->isCancelled()){
								$entity->kill();
							}
							break;
						case Item::EGG:
							$f = 1.5;
							$entity = Entity::createEntity("Egg", $this->getLevel(), $nbt, $this);
							$entity->setMotion($entity->getMotion()->multiply($f));
							$this->server->getPluginManager()->callEvent($ev = new ProjectileLaunchEvent($entity));
							if($ev->isCancelled()){
								$entity->kill();
							}
							break;
						case Item::ENCHANTING_BOTTLE:
							$f = 1.1;
							$entity = Entity::createEntity("ThrownExpBottle", $this->getLevel(), $nbt, $this);
							$entity->setMotion($entity->getMotion()->multiply($f));
							$this->server->getPluginManager()->callEvent($ev = new ProjectileLaunchEvent($entity));
							if($ev->isCancelled()){
								$entity->kill();
							}
							break;
						case Item::SPLASH_POTION:
							if($this->server->allowSplashPotion){
								$f = 1.1;
								$nbt["PotionId"] = new ShortTag("PotionId", $item->getDamage());
								$entity = Entity::createEntity("ThrownPotion", $this->getLevel(), $nbt, $this);
								$entity->setMotion($entity->getMotion()->multiply($f));
								$this->server->getPluginManager()->callEvent($ev = new ProjectileLaunchEvent($entity));
								if($ev->isCancelled()){
									$entity->kill();
								}
							}
							break;
						case Item::ENDER_PEARL:
							if(floor(($time = microtime(true)) - $this->lastEnderPearlUse) >= 1){
								$f = 1.1;
								$entity = Entity::createEntity("EnderPearl", $this->getLevel(), $nbt, $this);
								$entity->setMotion($entity->getMotion()->multiply($f));
								$this->server->getPluginManager()->callEvent($ev = new ProjectileLaunchEvent($entity));
								if($ev->isCancelled()){
									$entity->kill();
								}else{
									$this->lastEnderPearlUse = $time;
								}
							}
							break;
					}

					if($entity instanceof Projectile and $entity->isAlive()){
						if($reduceCount and $this->isSurvival()){
							$item->pop();
							$this->inventory->setItemInHand($item->getCount() > 0 ? $item : Item::get(Item::AIR));
						}
						$entity->spawnToAll();
						$this->getLevel()->addSound(new LaunchSound($this), $this->getViewers());
					}

					$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_ACTION, true);
					$this->startAction = $this->server->getTick();
				}
				break;
			case ProtocolInfo::PLAYER_ACTION_PACKET:
				if($this->spawned === false or (!$this->isAlive() and $packet->action !== PlayerActionPacket::ACTION_SPAWN_SAME_DIMENSION and $packet->action !== PlayerActionPacket::ACTION_SPAWN_OVERWORLD and $packet->action !== PlayerActionPacket::ACTION_SPAWN_NETHER)){
					break;
				}

				$pos = new Vector3($packet->x, $packet->y, $packet->z);

				switch($packet->action){
					case PlayerActionPacket::ACTION_START_BREAK:
						if($pos->distanceSquared($this) > 10000){
							break;
						}

						$target = $this->getLevel()->getBlock($pos);
						$ev = new PlayerInteractEvent($this, $this->inventory->getItemInHand(), $target, $packet->face, $target->getId() === 0 ? PlayerInteractEvent::LEFT_CLICK_AIR : PlayerInteractEvent::LEFT_CLICK_BLOCK);
						if($this->isSpectator() || $this->getLevel()->checkSpawnProtection($this, $target)){
									$ev->setCancelled();
								}

						$this->getServer()->getPluginManager()->callEvent($ev);

						if(!$ev->isCancelled()){
							$side = $target->getSide($packet->face);
							if($side instanceof Fire){
								$side->getLevel()->setBlock($side, new Air());
								break;
							}

							if(!$this->isCreative()){
								$breakTime = ceil($target->getBreakTime($this->inventory->getItemInHand()) * 20);
								if($breakTime > 0){
									$this->getLevel()->broadcastLevelEvent($pos, LevelEventPacket::EVENT_BLOCK_START_BREAK, (int) (65535 / $breakTime));
								}
							}

						}else{
							$this->inventory->sendHeldItem($this);
						}
						break;

					case PlayerActionPacket::ACTION_ABORT_BREAK:
						$this->getLevel()->broadcastLevelEvent($pos, LevelEventPacket::EVENT_BLOCK_STOP_BREAK);
						break;

					case PlayerActionPacket::ACTION_STOP_BREAK:
						$this->getLevel()->broadcastLevelEvent($pos, LevelEventPacket::EVENT_BLOCK_STOP_BREAK);
						break;

					case PlayerActionPacket::ACTION_RELEASE_ITEM:
						if($this->startAction > -1 and $this->getDataFlag(self::DATA_FLAGS, self::DATA_FLAG_ACTION)){
							if($this->inventory->getItemInHand()->getId() === Item::BOW){
								$bow = $this->inventory->getItemInHand();
								if($this->isSurvival() and !$this->inventory->contains(Item::get(Item::ARROW, -1))){
									$this->inventory->sendContents($this);
									break;
								}

								$arrow = null;

								$index = $this->inventory->first(Item::get(Item::ARROW, -1));

								if($index !== -1){
									$arrow = $this->inventory->getItem($index);
									$arrow->setCount(1);
								}elseif($this->isCreative()){
									$arrow = Item::get(Item::ARROW, 0, 1);
								}else{
									$this->inventory->sendContents($this);
									break;
								}

								$nbt = new CompoundTag("", [
									"Pos" => new ListTag("Pos", [
										new DoubleTag("", $this->x),
										new DoubleTag("", $this->y + $this->getEyeHeight()),
										new DoubleTag("", $this->z)
									]),
									"Motion" => new ListTag("Motion", [
										new DoubleTag("", -sin($this->yaw / 180 * M_PI) * cos($this->pitch / 180 * M_PI)),
										new DoubleTag("", -sin($this->pitch / 180 * M_PI)),
										new DoubleTag("", cos($this->yaw / 180 * M_PI) * cos($this->pitch / 180 * M_PI))
									]),
									"Rotation" => new ListTag("Rotation", [
										//yaw/pitch for arrows taken crosswise, not along the arrow shaft.
												new FloatTag("", ($this->yaw > 180 ? 360 : 0) - $this->yaw), //arrow yaw must range from -180 to +180
												new FloatTag("", -$this->pitch)
									]),
									"Fire" => new ShortTag("Fire", $this->isOnFire() ? 45 * 60 : ($bow->hasEnchantment(Enchantment::TYPE_BOW_FLAME) ? PHP_INT_MAX : 0)),
									"Potion" => new ShortTag("Potion", $arrow->getDamage())
								]);

								$diff = ($this->server->getTick() - $this->startAction);
								$p = $diff / 20;
								$f = min((($p ** 2) + $p * 2) / 3, 1) * 2;
								$ev = new EntityShootBowEvent($this, $bow, Entity::createEntity("Arrow", $this->getLevel(), $nbt, $this, $f == 2 ? true : false), $f);

								if($f < 0.1 or $diff < 5 or $this->isSpectator()){
									$ev->setCancelled();
								}

								$this->server->getPluginManager()->callEvent($ev);

								if($ev->isCancelled()){
									$ev->getProjectile()->kill();
									$this->inventory->sendContents($this);
								}else{
									$ev->getProjectile()->setBow(clone $bow);
									$ev->getProjectile()->setMotion($ev->getProjectile()->getMotion()->multiply($ev->getForce()));
									if($this->isSurvival()){
										if($arrow->getDamage() > 0){
											$this->inventory->removeItem($arrow);
											}elseif(!$bow->hasEnchantment(Enchantment::TYPE_BOW_INFINITY) and $arrow->getDamage() === 0){
													$this->inventory->removeItem($arrow);
										}
											if(($enchantment = $bow->getEnchantment(Enchantment::TYPE_MINING_DURABILITY)) !== null){
													if(mt_rand(0, $enchantment->getLevel()) !== 1){
														$bow->setDamage($bow->getDamage() + 1);
														if($bow->getDamage() >= 385){
															$this->inventory->setItemInHand(Item::get(Item::AIR, 0, 0));
														}else{
															$this->inventory->setItemInHand($bow);
														}
													}
											}else{
												$bow->setDamage($bow->getDamage() + 1);
												if($bow->getDamage() >= 385){
													$this->inventory->setItemInHand(Item::get(Item::AIR, 0, 0));
												}else{
													$this->inventory->setItemInHand($bow);
												}
											}
									}
									$projectile = $ev->getProjectile();
											if($projectile instanceof Projectile){
												$this->server->getPluginManager()->callEvent($projectileEv = new ProjectileLaunchEvent($projectile));
										if($projectileEv->isCancelled()){
											$ev->getProjectile()->kill();
										}else{
											$ev->getProjectile()->spawnToAll();
											$this->getLevel()->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_BOW);
										}
									}else{
										$ev->getProjectile()->spawnToAll();
									}
								}
							}
						}elseif($this->inventory->getItemInHand()->getId() === Item::BUCKET and $this->inventory->getItemInHand()->getDamage() === 1){ //Milk!
							$this->server->getPluginManager()->callEvent($ev = new PlayerItemConsumeEvent($this, $this->inventory->getItemInHand()));
							if($ev->isCancelled()){
								$this->inventory->sendContents($this);
								break;
							}

							$pk = new EntityEventPacket();
							$pk->eid = $this->getId();
							$pk->event = EntityEventPacket::USE_ITEM;
							$this->dataPacket($pk);
							$this->server->broadcastPacket($this->getViewers(), $pk);

							if($this->isSurvival()){
								$slot = $this->inventory->getItemInHand();
								$slot->pop();
								$this->inventory->setItemInHand($slot);
								$this->inventory->addItem(Item::get(Item::BUCKET, 0, 1));
							}

							$this->removeAllEffects();
						}else{
							$this->inventory->sendContents($this);
						}
						break;
					case PlayerActionPacket::ACTION_STOP_SLEEPING:
						$this->stopSleep();
						break;
					case PlayerActionPacket::ACTION_SPAWN_NETHER:
						if($this->awaitingDimensionChange){
							$this->awaitingDimensionChange = false;
							$pk = new ChangeDimensionPacket();
							$pk->dimension = $this->getLevel()->getDimension();
							$pk->x = $this->x;
							$pk->y = $this->y + 1.5;
							$pk->z = $this->z;
							$this->dataPacket($pk);

							$this->nextChunkOrderRun = 0;
							$this->usedChunks = [];
							$this->loadQueue = [];
							
							foreach($this->getLevel()->getViewersForPosition($this) as $viewer){
								$viewer->despawnFrom($this);
								$viewer->spawnTo($this);
							}
							break;
						}
						if($this->awaitingTeleport){
							$this->awaitingTeleport = false;
							break;
						}
						break;
					case PlayerActionPacket::ACTION_SPAWN_SAME_DIMENSION:
					case PlayerActionPacket::ACTION_SPAWN_OVERWORLD:
						if($this->isAlive() or !$this->isOnline()){
							break;
						}

						$this->respawn();
						break;
					case PlayerActionPacket::ACTION_JUMP:
							$this->jump();
						break 2;
					case PlayerActionPacket::ACTION_START_SPRINT:
						$ev = new PlayerToggleSprintEvent($this, true);
						$this->server->getPluginManager()->callEvent($ev);
						if($ev->isCancelled()){
							$this->sendData($this);
						}else{
							$this->setSprinting(true);
						}
						return true;
					case PlayerActionPacket::ACTION_STOP_SPRINT:
						$ev = new PlayerToggleSprintEvent($this, false);
						$this->server->getPluginManager()->callEvent($ev);
						if($ev->isCancelled()){
							$this->sendData($this);
						}else{
							$this->setSprinting(false);
						}
						return true;
					case PlayerActionPacket::ACTION_START_SNEAK:
						$this->sneak = 0;
						$ev = new PlayerToggleSneakEvent($this, true);
						$this->server->getPluginManager()->callEvent($ev);
						if($ev->isCancelled()){
							$this->sendData($this);
						}else{
							$this->setSneaking(true);
						}
						break 2;
					case PlayerActionPacket::ACTION_STOP_SNEAK:
						if($this->sneak > 15){
							$ev = new PlayerUseCheat($this, "SafeWalk", "Varible", $packet);
							$this->server->getPluginManager()->callEvent($ev);
							$this->sneak = 0;
						break;
						}
						$this->sneak++;
						$ev = new PlayerToggleSneakEvent($this, false);
						$this->server->getPluginManager()->callEvent($ev);
						if($ev->isCancelled()){
							$this->sendData($this);
						}else{
							$this->setSneaking(false);
						}
						break 2;
					case PlayerActionPacket::ACTION_START_GLIDE:
						$ev = new PlayerToggleGlideEvent($this, true);
						$this->server->getPluginManager()->callEvent($ev);
						if($ev->isCancelled() or $this->getInventory()->getChestplate()->getId() !== Item::ELYTRA){
							$this->sendData($this);
						}else{
							$this->setGliding(true);
						}
						break 2;
					case PlayerActionPacket::ACTION_STOP_GLIDE:
						$ev = new PlayerToggleGlideEvent($this, false);
						$this->server->getPluginManager()->callEvent($ev);
						if($ev->isCancelled()){
							$this->sendData($this);
						}else{
							$this->setGliding(false);
						}
						break 2;
					case PlayerActionPacket::ACTION_CONTINUE_BREAK:
						$block = $this->getLevel()->getBlock($pos);
						$this->getLevel()->broadcastLevelEvent($pos, LevelEventPacket::EVENT_PARTICLE_PUNCH_BLOCK, $block->getId() | ($block->getDamage() << 8) | ($packet->face << 16));
						break;
					default:
						assert(false, "Unhandled player action " . $packet->action . " from " . $this->getName());
				}

				$this->startAction = -1;
				$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_ACTION, false);
				break;

			case ProtocolInfo::REMOVE_BLOCK_PACKET:
				if($this->spawned === false or !$this->isAlive()){
					break;
				}
				$this->craftingType = self::CRAFTING_SMALL;
				$vector = new Vector3($packet->x, $packet->y, $packet->z);

				$item = $this->inventory->getItemInHand();
				$oldItem = clone $item;

				if($this->canInteract($vector->add(0.5, 0.5, 0.5), $this->isCreative() ? 13 : 7) and $this->getLevel()->useBreakOn($vector, $item, $this, $this->server->destroyBlockParticle)){
					if($this->isSurvival()){
						if(!$item->equals($oldItem) or $item->getCount() !== $oldItem->getCount()){
							$this->inventory->setItemInHand($item);
							$this->inventory->sendHeldItem($this);
						}

						$this->exhaust(0.025, PlayerExhaustEvent::CAUSE_MINING);
					}
					break;
				}

				$this->inventory->sendContents($this);
				$this->inventory->sendHeldItem($this);

				$target = $this->getLevel()->getBlock($vector);
				/** @var Block[] $blocks */
				$blocks = $target->getAllSides();
				$blocks[] = $target;

				$this->getLevel()->sendBlocks([$this], $blocks, UpdateBlockPacket::FLAG_ALL_PRIORITY);

				foreach($blocks as $b){
						$tile = $this->getLevel()->getTile($b);
					if($tile instanceof Spawnable){
						$tile->spawnTo($this);
					}
				}

				break;
			case ProtocolInfo::MOB_ARMOR_EQUIPMENT_PACKET:
				break;
			case ProtocolInfo::PLAYER_INPUT_PACKET:
				//TODO
				break;
			case ProtocolInfo::INTERACT_PACKET:
				if($this->spawned === false or !$this->isAlive()){
					break;
				}

				$this->craftingType = self::CRAFTING_SMALL;

				$target = $this->getLevel()->getEntity($packet->target);

				$cancelled = false;

				if($target instanceof Player and $this->server->getConfigBoolean("pvp", true) === false){
					$cancelled = true;
				}

				if($target instanceof Entity and $this->getGamemode() !== Player::VIEW and $this->isAlive() and $target->isAlive()){
					if($packet->action === InteractPacket::ACTION_LEFT_CLICK){
						if($target instanceof DroppedItem or $target instanceof Arrow){
							$this->kick("Attempting to attack an invalid entity");
							$this->server->getLogger()->warning($this->getServer()->getLanguage()->translateString("pocketmine.player.invalidEntity", [$this->getName()]));
							break;
						}

						if($this->attackCooldown > 0){
							break;
						}
						$this->attackCooldown = 5;

						$item = $this->inventory->getItemInHand();

						if(!$this->canInteract($target, 8) or $this->isSpectator()){
							$cancelled = true;
						}elseif($target instanceof Player){
							if(($target->getGamemode() & 0x01) > 0){
								break;
							}elseif($this->server->getConfigBoolean("pvp") !== true or $this->server->getDifficulty() === 0){
								$cancelled = true;
							}
						}

						$knockback = 0.4;
						if($this->isSprinting()){
							$knockback = 0.52;
						}

						$ev = new EntityDamageByEntityEvent($this, $target, EntityDamageEvent::CAUSE_ENTITY_ATTACK, $item->getModifyAttackDamage($target), $knockback);
						if($cancelled){
							$ev->setCancelled();
						}

						if(!$this->isFlying() and $this->fallDistance > 0 and !$this->hasEffect(Effect::BLINDNESS) and !$this->isInsideOfWater()){
							$ev->setDamage($ev->getDamage() / 2, EntityDamageEvent::MODIFIER_CRITICAL);
						}

						if($target->attack($ev)){
							$fireAspectL = $item->getEnchantmentLevel(Enchantment::TYPE_WEAPON_FIRE_ASPECT);
							if($fireAspectL > 0){
								$fireEv = new EntityCombustByEntityEvent($this, $target, $fireAspectL * 4, $ev->getFireProtectL());
								Server::getInstance()->getPluginManager()->callEvent($fireEv);
								if(!$fireEv->isCancelled()){
									$target->setOnFire($fireEv->getDuration());
								}
							}
							//Thorns
							if($this->isSurvival()){
								$ev->createThornsDamage();
								if($ev->getThornsDamage() > 0){
									$thornsEvent = new EntityDamageByEntityEvent($target, $this, EntityDamageEvent::CAUSE_ENTITY_ATTACK, $ev->getThornsDamage(), 0);
									if(!$thornsEvent->isCancelled()){
										if($this->attack($thornsEvent)){
											$ev->setThornsArmorUse();
										}
									}
								}
							}
						}

						if($ev->isCancelled()){
							if($item->isTool() and $this->isSurvival()){
								$this->inventory->sendContents($this);
							}
							return;
						}

						$this->setSprinting(false);

						if($ev->getDamage(EntityDamageEvent::MODIFIER_CRITICAL) > 0){
							$pk = new AnimatePacket();
							$pk->action = AnimatePacket::ACTION_CRITICAL_HIT;
							$pk->eid = $target->getId();
							$this->server->broadcastPacket($target->getViewers(), $pk);
							if($target instanceof Player){
								$target->dataPacket($pk);
							}
						}

						if($this->isSurvival()){
							if($item->isTool()){
								if($item->useOn($target) and $item->getDamage() >= $item->getMaxDurability()){
									$this->inventory->setItemInHand(Item::get(Item::AIR, 0, 1));
								}else{
									$this->inventory->setItemInHand($item);
								}
							}

							$this->exhaust(0.3, PlayerExhaustEvent::CAUSE_ATTACK);
						}
					}
				}


				break;
			case ProtocolInfo::ANIMATE_PACKET:
				if($this->spawned === false or !$this->isAlive()){
					break;
				}

				if($packet->eid !== $this->getId()){
					$this->close("", "disconnectionScreen.invalidName");
					$this->server->getNetwork()->blockAddress($this->getAddress(), 1199);
					return;
				}

				$this->server->getPluginManager()->callEvent($ev = new PlayerAnimationEvent($this, $packet->action));
				if($ev->isCancelled()){
					break;
				}

				$pk = new AnimatePacket();
				$pk->eid = $this->getId();
				$pk->action = $ev->getAnimationType();
				$pk->rowingTime = $packet->rowingTime;
				$this->server->broadcastPacket($this->getViewers(), $pk);
				break;
			case ProtocolInfo::SET_HEALTH_PACKET: //Not used
				break;
			case ProtocolInfo::ENTITY_EVENT_PACKET:
				if($this->spawned === false or !$this->isAlive()){
					break;
				}

				if($this->craftingType !== self::CRAFTING_ANVIL and $packet->event !== EntityEventPacket::XP){
					$this->craftingType = self::CRAFTING_SMALL;
				}

				$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_ACTION, false); //TODO: check if this should be true

				switch($packet->event){
					case EntityEventPacket::EATING_ITEM:
								if($packet->data === 0){
									return false;
								}

								if($packet->data < 256 or $packet->data > 512){
									$this->server->getNetwork()->blockAddress($this->getAddress(), 1204);
									$this->getServer()->getLogger()->notice("Bad eating id {$packet->data} passed from {$this->getName()}");
									return false;
								}

								if($packet->data !== ($expectId = $this->getInventory()->getItemInHand()->getId())){
									$this->server->getLogger()->debug("Player {$this->getName()} send invalid data in eating event expect {$expectId} passed {$packet->data}");
									return false;
								}

								$this->dataPacket($packet);
								$this->server->broadcastPacket($this->getViewers(), $packet);

								break;
					case EntityEventPacket::USE_ITEM: //Eating
						$slot = $this->inventory->getItemInHand();

						if($slot->canBeConsumed()){
							$ev = new PlayerItemConsumeEvent($this, $slot);
							if(!$slot->canBeConsumedBy($this)){
								$ev->setCancelled();
							}
							$this->server->getPluginManager()->callEvent($ev);
							if(!$ev->isCancelled()){
								$slot->onConsume($this);
							}else{
								$this->inventory->sendContents($this);
							}
						}
						break;
					case EntityEventPacket::XP:
						if($this->spawned === false or !$this->isAlive()){
					break;
				}
			$this->updateExperience();
						if(!is_int($packet->data) or $packet->data > 100 or $packet->data === 0){
							break;
						}
						if($this->craftingType === self::CRAFTING_ANVIL){
							$inventory = null;
							foreach($this->windowIndex as $window){
								if($window instanceof AnvilInventory){
									$inventory = $window;
									break;
								}
							}
							if($inventory === null){
								$this->craftingType = 0;
								break;
							}
							$inventory->onResolve($this, abs($packet->data));
						}elseif($this->craftingType === self::CRAFTING_ENCHANT){
							$inventory = null;
							foreach($this->windowIndex as $window){
								if($window instanceof EnchantInventory){
									$inventory = $window;
									break;
								}
							}
							if($inventory === null){
								$this->craftingType = 0;
								break;
							}
							$inventory->onResolve($this, abs($packet->data));
						}
						break;
				}
				break;
			case ProtocolInfo::DROP_ITEM_PACKET:
				if($this->spawned === false or !$this->isAlive()){
					break;
				}
				if($packet->item->getId() === Item::AIR){
					/**
					 * This is so stupid it's unreal.
					 * Windows 10 Edition Beta drops the contents of the crafting grid when the inventory closes - including air.
					 */
					break;
				}

				if(($this->isCreative() and $this->server->limitedCreative)){
					break;
				}

				$this->getTransactionQueue()->addTransaction(new DropItemTransaction($packet->item));
				break;
			case ProtocolInfo::COMMAND_STEP_PACKET:
				/** @var CommandStepPacket $packet */
				if($this->spawned === false or !$this->isAlive()){
					break;
				}
				$this->craftingType = 0;
				$commandText = $packet->command;
				if($packet->inputJson !== null){
					if(is_countable($packet->inputJson)){
							if(count($packet->inputJson) > 15){
								$this->server->getNetwork()->blockAddress($this->getAddress(), 1209);
								$this->close("", "", false);
								return;
						}
					}

					foreach($packet->inputJson as $arg){ //command ordering will be an issue
						if(!is_object($arg)) //anti bot
							$commandText .= " " . $arg;
					}
				}
				$this->server->getPluginManager()->callEvent($ev = new PlayerCommandPreprocessEvent($this, "/" . $commandText));
				if($ev->isCancelled()){
					break;
				}

				Timings::$playerCommandTimer->startTiming();
				$this->server->dispatchCommand($ev->getPlayer(), substr($ev->getMessage(), 1));
				Timings::$playerCommandTimer->stopTiming();
				break;
			case ProtocolInfo::TEXT_PACKET:
				if($this->spawned === false or !$this->isAlive() or $this->loginStatus !== self::STATUS_LOGINED){
					break;
				}
				$this->craftingType = self::CRAFTING_SMALL;
				if($packet->type === TextPacket::TYPE_CHAT){
					if($packet->message === "Variable - the best mcpe hacked client!" and $packet->source === ""){//Tregger Cheat function Spammer(Varible)
						$ev = new PlayerUseCheat($this, "Spammer", "Varible", $packet);
						$this->server->getPluginManager()->callEvent($ev);
					}
					if($packet->message === "Halcyon - the best mcpe hacked client!" and $packet->source === ""){//Tregger Cheat function Spammer(Halcyon)
						$ev = new PlayerUseCheat($this, "Spammer", "Halcyon", $packet);
						$this->server->getPluginManager()->callEvent($ev);
					}
					if($packet->source !== "" and $packet->source !== $this->getNameTag()){//Tregger Cheat function NameProtect(Varible)
						/*$ev = new PlayerUseCheat($this, "NameProtect", "Varible", $packet);
						$this->server->getPluginManager()->callEvent($ev);*/
					}
					if($packet->source === ""){//Tregger Cheat function SendTextPacket(Varible)
						$ev = new PlayerUseCheat($this, "SendTextPacket", "Varible", $packet);
						$this->server->getPluginManager()->callEvent($ev);
					}

					if(strlen($packet->message) > 350){
						$this->server->getNetwork()->blockAddress($this->getAddress(), 10); //TODO: давать шанс игрокам которые набрали 350 символов..
						break;
					}
					$packet->message = TextFormat::clean($packet->message, $this->removeFormat);
					foreach(explode("\n", $packet->message) as $message){
						if(trim($message) !== "" and strlen($message) <= 512 * 4 and mb_strlen($message, 'UTF-8') <= 512 and $this->messageCounter-- > 0){
						//if(trim($message) != "" and strlen($message) <= 255 and $this->messageCounter-- > 0){
							if(substr($message, 0, 2) === "./"){ //Command (./ = fast hack for old plugins post 0.16)
								$message = substr($message, 1);
							}

							$ev = new PlayerCommandPreprocessEvent($this, $message);

							if(mb_strlen($ev->getMessage(), "UTF-8") > 320){
								$ev->setCancelled();
							}
							$this->server->getPluginManager()->callEvent($ev);

							if($ev->isCancelled()){
								break;
							}

							if(substr($ev->getMessage(), 0, 1) === "/"){
								Timings::$playerCommandTimer->startTiming();
								$this->server->dispatchCommand($ev->getPlayer(), substr($ev->getMessage(), 1));
								Timings::$playerCommandTimer->stopTiming();
							}else{
								$this->server->getPluginManager()->callEvent($ev = new PlayerChatEvent($this, $ev->getMessage()));
								if(!$ev->isCancelled()){
									$this->server->broadcastMessage($this->getServer()->getLanguage()->translateString($ev->getFormat(), [
										$ev->getPlayer()->getDisplayName(),
										$ev->getMessage()
									]), $ev->getRecipients());
								}
							}
						}
					}
				}
				break;
			case ProtocolInfo::CONTAINER_CLOSE_PACKET:
				if($this->spawned === false or $packet->windowid === 0){
					break;
				}
				$this->craftingType = self::CRAFTING_SMALL;
				if(isset($this->windowIndex[$packet->windowid])){
					$this->removeWindow($this->windowIndex[$packet->windowid]);
				}

				/**
				 * Drop anything still left in the crafting inventory
				 * This will usually never be needed since Windows 10 clients will send DropItemPackets
				 * which will cause this to happen anyway, but this is here for when transactions
				 * fail and items end up stuck in the crafting inventory.
				 */
				foreach($this->getFloatingInventory()->getContents() as $item){
					$this->getInventory()->addItem($item);
				}
				$this->getFloatingInventory()->clearAll();
				break;

			case ProtocolInfo::CRAFTING_EVENT_PACKET:
				if($this->spawned === false or !$this->isAlive()){
					break;
				}
				/**
				 * For some annoying reason, anvils send window ID 255 when crafting with them instead of the _actual_ anvil window ID
				 * The result of this is anvils immediately closing when used. This is highly unusual, especially since the
				 * container set slot packets send the correct window ID, but... eh
				 */
				 elseif(!isset($this->windowIndex[$packet->windowId])){
 					$this->inventory->sendContents($this);
 					$pk = new ContainerClosePacket();
 					$pk->windowid = $packet->windowId;
 					$this->dataPacket($pk);
 					break;
 				}

				$recipe = $this->server->getCraftingManager()->getRecipe($packet->id);

				if(($recipe instanceof BigShapelessRecipe or $recipe instanceof BigShapedRecipe) and $this->craftingType === 0){
					$this->server->getLogger()->debug("Received big crafting recipe from " . $this->getName() . " with no crafting table open");
					$this->inventory->sendContents($this);
					break;
				}elseif($recipe === null){
					$this->server->getLogger()->debug("Null (unknown) crafting recipe received from " . $this->getName() . " for " . $packet->output[0]);
					$this->inventory->sendContents($this);
					break;
				}

				$canCraft = true;

				if(count($packet->input) === 0){
					/* If the packet "input" field is empty this needs to be handled differently.
					 * "input" is used to tell the server what items to remove from the client's inventory
					 * Because crafting takes the materials in the crafting grid, nothing needs to be taken from the inventory
					 * Instead, we take the materials from the crafting inventory
					 * To know what materials we need to take, we have to guess the crafting recipe used based on the
					 * output item and the materials stored in the crafting items
					 * The reason we have to guess is because Win10 sometimes sends a different recipe UUID
					 * say, if you put the wood for a door in the right hand side of the crafting grid instead of the left
					 * it will send the recipe UUID for a wooden pressure plate. Unknown currently whether this is a client
					 * bug or if there is something wrong with the way the server handles recipes.
					 * TODO: Remove recipe correction and fix desktop crafting recipes properly.
					 * In fact, TODO: Rewrite crafting entirely.
					 */
					$possibleRecipes = $this->server->getCraftingManager()->getRecipesByResult($packet->output[0]);
					if(!$packet->output[0]->equals($recipe->getResult())){
						$this->server->getLogger()->debug("Mismatched desktop recipe received from player " . $this->getName() . ", expected " . $recipe->getResult() . ", got " . $packet->output[0]);
					}
					$recipe = null;
					foreach($possibleRecipes as $r){
						/* Check the ingredient list and see if it matches the ingredients we've put into the crafting grid
						 * As soon as we find a recipe that we have all the ingredients for, take it and run with it. */

						//Make a copy of the floating inventory that we can make changes to.
						$floatingInventory = clone $this->floatingInventory;
						$ingredients = $r->getIngredientList();

						//Check we have all the necessary ingredients.
						foreach($ingredients as $ingredient){
							if(!$floatingInventory->contains($ingredient)){
								//We're short on ingredients, try the next recipe
								$canCraft = false;
								break;
							}
							//This will only be reached if we have the item to take away.
							$floatingInventory->removeItem($ingredient);
						}
						if($canCraft){
							//Found a recipe that works, take it and run with it.
							$recipe = $r;
							break;
						}
					}

					if($recipe !== null){
						$this->server->getPluginManager()->callEvent($ev = new CraftItemEvent($this, $ingredients, $recipe));

						if($ev->isCancelled()){
							$this->inventory->sendContents($this);
							break;
						}

						$this->floatingInventory = $floatingInventory; //Set player crafting inv to the idea one created in this process
						$this->floatingInventory->addItem(clone $recipe->getResult()); //Add the result to our picture of the crafting inventory
					}else{
						$this->server->getLogger()->debug("Unmatched desktop crafting recipe " . $packet->id . " from player " . $this->getName());
						$this->inventory->sendContents($this);
						break;
					}
				}else{
					if($recipe instanceof ShapedRecipe){
						for($x = 0; $x < 3 and $canCraft; ++$x){
							for($y = 0; $y < 3; ++$y){
								$item = $packet->input[$y * 3 + $x];
								$ingredient = $recipe->getIngredient($x, $y);
								if($item->getCount() > 0 and $item->getId() > 0){
									if($ingredient === null){
										$canCraft = false;
										break;
									}
									if($ingredient->getId() != 0 and !$ingredient->equals($item, !$ingredient->hasAnyDamageValue(), $ingredient->hasCompoundTag())){
										$canCraft = false;
										break;
									}

								}elseif($ingredient !== null and $item->getId() !== 0){
									$canCraft = false;
									break;
								}
							}
						}
					}elseif($recipe instanceof ShapelessRecipe){
						$needed = $recipe->getIngredientList();

						for($x = 0; $x < 3 and $canCraft; ++$x){
							for($y = 0; $y < 3; ++$y){
								$item = clone $packet->input[$y * 3 + $x];

								foreach($needed as $k => $n){
									if($n->equals($item, !$n->hasAnyDamageValue(), $n->hasCompoundTag())){
										$remove = min($n->getCount(), $item->getCount());
										$n->setCount($n->getCount() - $remove);
										$item->setCount($item->getCount() - $remove);

										if($n->getCount() === 0){
											unset($needed[$k]);
										}
									}
								}

								if($item->getCount() > 0){
									$canCraft = false;
									break;
								}
							}
						}
						if(count($needed) > 0){
							$canCraft = false;
						}
					}else{
						$canCraft = false;
					}

					/** @var Item[] $ingredients */
					$ingredients = $packet->input;
					$result = $packet->output[0];

					if(!$canCraft or !$recipe->getResult()->equals($result)){
						$this->server->getLogger()->debug("Unmatched recipe " . $recipe->getId() . " from player " . $this->getName() . ": expected " . $recipe->getResult() . ", got " . $result . ", using: " . implode(", ", $ingredients));
						$this->inventory->sendContents($this);
						break;
					}

					$used = array_fill(0, $this->inventory->getSize(), 0);

					foreach($ingredients as $ingredient){
						$slot = -1;
						foreach($this->inventory->getContents() as $index => $item){
							if($ingredient->getId() !== 0 and $ingredient->equals($item, !$ingredient->hasAnyDamageValue(), $ingredient->hasCompoundTag()) and ($item->getCount() - $used[$index]) >= 1){
								$slot = $index;
								$used[$index]++;
								break;
							}
						}

						if($ingredient->getId() !== 0 and $slot === -1){
							$canCraft = false;
							break;
						}
					}

					if(!$canCraft){
						$this->server->getLogger()->debug("Unmatched recipe " . $recipe->getId() . " from player " . $this->getName() . ": client does not have enough items, using: " . implode(", ", $ingredients));
						$this->inventory->sendContents($this);
						break;
					}

					$this->server->getPluginManager()->callEvent($ev = new CraftItemEvent($this, $ingredients, $recipe));

					if($ev->isCancelled()){
						$this->inventory->sendContents($this);
						break;
					}

					foreach($used as $slot => $count){
						if($count === 0){
							continue;
						}

						$item = $this->inventory->getItem($slot);

						if($item->getCount() > $count){
							$newItem = clone $item;
							$newItem->setCount($item->getCount() - $count);
						}else{
							$newItem = Item::get(Item::AIR, 0, 0);
						}

						$this->inventory->setItem($slot, $newItem);
					}

					$extraItem = $this->inventory->addItem($recipe->getResult());
					if(count($extraItem) > 0 and !$this->isCreative()){ //Could not add all the items to our inventory (not enough space)
						foreach($extraItem as $item){
							$this->getLevel()->dropItem($this, $item);
						}
					}
				}

				switch($recipe->getResult()->getId()){
					case Item::WORKBENCH:
						$this->awardAchievement("buildWorkBench");
						break;
					case Item::WOODEN_PICKAXE:
						$this->awardAchievement("buildPickaxe");
						break;
					case Item::FURNACE:
						$this->awardAchievement("buildFurnace");
						break;
					case Item::WOODEN_HOE:
						$this->awardAchievement("buildHoe");
						break;
					case Item::BREAD:
						$this->awardAchievement("makeBread");
						break;
					case Item::CAKE:
						//TODO: detect complex recipes like cake that leave remains
						$this->awardAchievement("bakeCake");
						$this->inventory->addItem(Item::get(Item::BUCKET, 0, 3));
						break;
					case Item::STONE_PICKAXE:
					case Item::GOLD_PICKAXE:
					case Item::IRON_PICKAXE:
					case Item::DIAMOND_PICKAXE:
						$this->awardAchievement("buildBetterPickaxe");
						break;
					case Item::WOODEN_SWORD:
						$this->awardAchievement("buildSword");
						break;
					case Item::DIAMOND:
						$this->awardAchievement("diamond");
						break;
				}

				break;

			case ProtocolInfo::CONTAINER_SET_SLOT_PACKET:
				if($this->spawned === false or !$this->isAlive()){
					break;
				}

				/** @var ContainerSetSlotPacket $packet */
				if($packet->slot < 0){
					break;
				}

				if($packet->windowid === 0){ //Our inventory
					if($packet->slot >= $this->inventory->getSize()){
						break;
					}

					$transaction = new BaseTransaction($this->inventory, $packet->slot, $packet->item);
					$this->getTransactionQueue()->addTransaction($transaction);

					if($this->craftingType === self::CRAFTING_ANVIL){
						$inventory = null;
						foreach($this->windowIndex as $window){
							if($window instanceof AnvilInventory){
								$inventory = $window;
								break;
							}
						}
						if($inventory === null){
							$this->craftingType = 0;
							break;
						}

						$inventory->handleChange($this, $this->getInventory()->getItem($packet->slot), $packet->item, $packet->slot);
			$this->updateExperience();
					}elseif($this->craftingType === self::CRAFTING_ENCHANT){
						$inventory = null;
						foreach($this->windowIndex as $window){
							if($window instanceof EnchantInventory){
								$inventory = $window;
								break;
							}
						}
						if($inventory === null){
							$this->craftingType = 0;
							break;
						}
						$inventory->handleChange($this, $this->getInventory()->getItem($packet->slot), $packet->item, $packet->slot);
			$this->updateExperience();
					}

				}elseif($packet->windowid === ContainerSetContentPacket::SPECIAL_ARMOR){ //Our armor
					if($packet->slot >= 4){
						break;
					}

					$transaction = new BaseTransaction($this->inventory, $packet->slot + $this->inventory->getSize(), $packet->item);
					$this->getTransactionQueue()->addTransaction($transaction);
				}elseif(isset($this->windowIndex[$packet->windowid])){
					//Transaction for non-player-inventory window, such as anvil, chest, etc.

					$inv = $this->windowIndex[$packet->windowid];
					$achievements = [];

					if($inv instanceof FurnaceInventory and $inv->getItem($packet->slot)->getId() === Item::IRON_INGOT and $packet->slot === FurnaceInventory::RESULT){
						$achievements[] = "acquireIron";
					}

					$transaction = new BaseTransaction($inv, $packet->slot, $packet->item, $achievements);
					$this->getTransactionQueue()->addTransaction($transaction);
				}else{
					//Client sent a transaction for a window which the server doesn't think they have open
					break;
				}

				break;
			case ProtocolInfo::BLOCK_ENTITY_DATA_PACKET:
				if($this->spawned === false or !$this->isAlive()){
					break;
				}
				$this->craftingType = self::CRAFTING_SMALL;

				$pos = new Vector3($packet->x, $packet->y, $packet->z);
				if($pos->distanceSquared($this) > 10000 or $this->getLevel()->checkSpawnProtection($this, $pos)){
					break;
				}

				$t = $this->getLevel()->getTile($pos);
				if($t instanceof Spawnable){
					$nbt = new NBT(NBT::LITTLE_ENDIAN);
					$nbt->read($packet->namedtag, false, true);
					$nbt = $nbt->getData();
					if(!$t->updateCompoundTag($nbt, $this)){
						$t->spawnTo($this);
					}
				}
				break;
			case ProtocolInfo::REQUEST_CHUNK_RADIUS_PACKET:
					$radius = $packet->radius;
					if ($radius <= 80 and $radius >= 4) {
						if ($this->getDeviceOS() === 1 or $this->getDeviceOS() === 2) {
							if ($radius > 22) {
								$this->server->getNetwork()->blockAddress($this->getAddress(), 1500); //типо защита от прокси елисея)))
							}
						}
						$this->setViewDistance($radius);
					}else{
						$this->server->getNetwork()->blockAddress($this->getAddress(), 1201);
					}
				break;
			case ProtocolInfo::SET_PLAYER_GAME_TYPE_PACKET:
				if(!$this->isOp() and $packet->gamemode !== $this->gamemode){
					//Set this back to default. TODO: handle this properly
					$this->sendGamemode();
					$this->sendSettings();
				}
				break;
			case ProtocolInfo::ITEM_FRAME_DROP_ITEM_PACKET:
				if($this->spawned === false or !$this->isAlive()){
					break;
				}

						$tile = $this->getLevel()->getTileAt($packet->x, $packet->y, $packet->z);
				if($tile instanceof ItemFrame){
					$this->server->getPluginManager()->callEvent($ev = new ItemFrameDropItemEvent($this, $tile->getBlock(), $tile, $tile->getItem()));
					if($this->isSpectator() or $ev->isCancelled()){
						$tile->spawnTo($this);
						break;
					}

					if(lcg_value() <= $tile->getItemDropChance()){
						$this->getLevel()->dropItem($tile->getBlock(), $tile->getItem());
					}
					$tile->setItem(null);
					$tile->setItemRotation(0);
				}

				break;
			default:
				break;
		}

		$timings->stopTiming();
	}

	/*public function checkJwt(LoginPacket $packet): void{
		try{
			$authenticated = false;

			$currentKey = null;
			$first = true;

			foreach($packet->chainData["chain"] as $jwt){
				if(self::validateToken($jwt, $currentKey, $first)){
					$this->authenticated = true;
				}
				$first = false;
			}

			if(self::validateToken($packet->clientDataJwt, $currentKey)){
				$authenticated = true;
			}

			$error = null;
		}catch(VerifyLoginException $e){
			$error = $e->getMessage();
		}
		$this->onVerifyCompleted($packet, $error, $authenticated);
	}

	private static function validateToken(string $jwt, ?string &$currentPublicKey, bool $first = false) : bool{
	 $authenticated = false;

	 $rawParts = explode('.', $jwt);
	 if(count($rawParts) !== 3){
		 throw new VerifyLoginException("Wrong number of JWT parts, expected 3, got " . count($rawParts));
	 }
	 [$headB64, $payloadB64, $sigB64] = $rawParts;

	 $headers = json_decode(base64_decode(strtr($headB64, '-_', '+/'), true), true);

	 if($currentPublicKey === null){
		 if(!$first){
			 throw new VerifyLoginException("Previous keychain link does not have expected public key.");
		 }

		 //First link, check that it is self-signed
		 $currentPublicKey = $headers["x5u"];
	 }elseif($headers["x5u"] !== $currentPublicKey){
		 //Fast path: if the header key doesn't match what we expected, the signature isn't going to validate anyway
		 throw new VerifyLoginException("Failed to verify keychain link signature.");
	 }

	 $plainSignature = base64_decode(strtr($sigB64, '-_', '+/'), true);

	 //OpenSSL wants a DER-encoded signature, so we extract R and S from the plain signature and crudely serialize it.

	 if(strlen($plainSignature) !== 96){
		 throw new VerifyLoginException("Wrong signature length, expected 96, got " . strlen($plainSignature));
	 }

	 [$rString, $sString] = str_split($plainSignature, 48);

	 $rString = ltrim($rString, "\x00");
	 if(ord($rString[0]) >= 128){ //Would be considered signed, pad it with an extra zero
		 $rString = "\x00" . $rString;
	 }

	 $sString = ltrim($sString, "\x00");
	 if(ord($sString[0]) >= 128){ //Would be considered signed, pad it with an extra zero
		 $sString = "\x00" . $sString;
	 }

	 //0x02 = Integer ASN.1 tag
	 $sequence = "\x02" . chr(strlen($rString)) . $rString . "\x02" . chr(strlen($sString)) . $sString;
	 //0x30 = Sequence ASN.1 tag
	 $derSignature = "\x30" . chr(strlen($sequence)) . $sequence;

	 $v = openssl_verify("$headB64.$payloadB64", $derSignature, "-----BEGIN PUBLIC KEY-----\n" . wordwrap($currentPublicKey, 64, "\n", true) . "\n-----END PUBLIC KEY-----\n", OPENSSL_ALGO_SHA384);
	 if($v !== 1){
		 throw new VerifyLoginException("Failed to verify keychain link signature.");
	 }

	 if($currentPublicKey === self::MOJANG_ROOT_PUBLIC_KEY){
		 $authenticated = true; //we're signed into xbox live
	 }

	 $claims = json_decode(base64_decode(strtr($payloadB64, '-_', '+/'), true), true);

	 $time = time();
	 if(isset($claims["nbf"]) and $claims["nbf"] > $time + self::CLOCK_DRIFT_MAX){
		 throw new VerifyLoginException("Убедитесь что на вашем устройстве время и часовой пояс выставленны автоматически.");
	 }

	 if(isset($claims["exp"]) and $claims["exp"] < $time - self::CLOCK_DRIFT_MAX){
		 throw new VerifyLoginException("Убедитесь что на вашем устройстве время и часовой пояс выставленны автоматически.");
	 }

	 $currentPublicKey = $claims["identityPublicKey"] ?? null; //if there are further links, the next link should be signed with this
	 return $authenticated;
 }*/

	public function onVerifyCompleted(?string $identityPublicKey, ?string $error, bool $signedByMojang) : void{
		if($this->closed){
			return;
		}

		if(!$this->isConnected()){
			$this->getServer()->getLogger()->error("Player " . $this->getName() . " was disconnected before their login could be verified");
		}

		if($error !== null){
			$this->close("", $this->server->getLanguage()->translateString($error));
			$this->getServer()->getLogger()->notice("Invalid session for {$this->getName()}. Reason: " . $this->server->getLanguage()->translateString($error));
			return;
		}

		$this->xboxAuthenticated = $signedByMojang;
		if(!$this->xboxAuthenticated){
			if($this->server->getConfigBoolean("online-mode", false)){ //use kick to allow plugins to cancel this
				$this->close("", $this->server->getLanguage()->translateString("disconnectionScreen.notAuthenticated"));
				return;
			}
			$this->server->getLogger()->debug($this->getName() . " is NOT logged into Xbox Live");
		}else{
			$this->server->getLogger()->debug($this->getName() . " is logged into Xbox Live");
		}

		$identityPublicKey = base64_decode($identityPublicKey, true);

		if($identityPublicKey === false){
			//if this is invalid it should have borked VerifyLoginTask
			throw new \InvalidArgumentException("We should never have reached here if the key is invalid");
		}

		if(EncryptionContext::$ENABLED){
			$this->getServer()->getScheduler()->scheduleAsyncTask(new PrepareEncryptionTask(
				$identityPublicKey,
				function(string $encryptionKey, string $publicServerKey, string $serverToken) : void{
					if(!$this->isConnected()){
						return;
					}

					$pk = new ServerToClientHandshakePacket();
					$pk->publicKey = $publicServerKey;
					$pk->serverToken = $serverToken;
					$this->dataPacket($pk, false, true); //make sure this gets sent before encryption is enabled

					$this->awaitingEncryptionHandshake = true;
					$this->cipher = EncryptionContext::cfb8($encryptionKey);
					$this->server->getLogger()->debug("Enabled encryption for " . $this->username);
				}
			));
		}else{
			$this->processLogin();
		}
	}

	public function getCipher(): ?EncryptionContext{
		return $this->cipher;
	}

	/**
	 * Kicks a player from the server
	 *
	 * @param string $reason
	 * @param bool	 $isAdmin
	 *
	 * @return bool
	 */
	public function kick(string $reason = "", bool $isAdmin = true, $quitMessage = null) : bool{
		$this->server->getPluginManager()->callEvent($ev = new PlayerKickEvent($this, $reason, $quitMessage ?? $this->getLeaveMessage()));
		if(!$ev->isCancelled()){
			$reason = $ev->getReason();
			$message = $reason;
			if($isAdmin){
				if(!$this->isBanned()){
					$message = "Kicked by admin." . ($reason !== "" ? " Reason: " . $reason : "");
				}
			}else{
				if($reason === ""){
					$message = "disconnectionScreen.noReason";
				}
			}
			$this->close($ev->getQuitMessage(), $message);

			return true;
		}

		return false;
	}

	/**
	 * @param Item $item
	 *
	 * Drops the specified item in front of the player.
	 */
	public function dropItem(Item $item){
		if($this->spawned === false or !$this->isAlive()){
			return;
		}

		if(($this->isCreative() and $this->server->limitedCreative) or $this->isSpectator()){
			//Ignore for limited creative
			return;
		}

		if($item->getId() === Item::AIR or $item->getCount() < 1){
			//Ignore dropping air or items with bad counts
			return;
		}

		$ev = new PlayerDropItemEvent($this, $item);
		$this->server->getPluginManager()->callEvent($ev);
		if($ev->isCancelled()){
			$this->getFloatingInventory()->removeItem($item);
			$this->getInventory()->addItem($item);
			return;
		}

		$motion = $this->getDirectionVector()->multiply(0.4);

		$this->getLevel()->dropItem($this->add(0, 1.3, 0), $item, $motion, 40);

		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_ACTION, false);
	}

	public function setXpLevel(int $level) : bool{
		if(parent::setXpLevel($level)){
			$pk = new EntityEventPacket();
			$pk->eid = $this->getId();
			$pk->event = EntityEventPacket::PLAYER_ADD_XP_LEVELS;
			$pk->data = $level - $this->getXpLevel();
			$this->dataPacket($pk); //не протестированно полностью
			return true;
		}
		return false;
	}

	/**
	 * Adds a title text to the user's screen, with an optional subtitle.
	 *
	 * @param string $title
	 * @param string $subtitle
	 * @param int		$fadeIn	Duration in ticks for fade-in. If -1 is given, client-sided defaults will be used.
	 * @param int		$stay		Duration in ticks to stay on screen for
	 * @param int		$fadeOut Duration in ticks for fade-out.
	 */
	public function sendActionBar(string $title, string $subtitle = "", int $fadeIn = -1, int $stay = -1, int $fadeOut = -1){
		$this->setTitleDuration($fadeIn, $stay, $fadeOut);
		if($subtitle !== ""){
			$this->sendTitleText($subtitle, SetTitlePacket::TYPE_SUB_TITLE);
		}
		$this->sendTitleText($title, SetTitlePacket::TYPE_TITLE);
	}

	/*********/
	/**
	 * @param string $title
	 * @param string $subtitle
	 * @param int		$fadeIn
	 * @param int		$stay
	 * @param int		$fadeOut
	 */
	public function addTitle(string $title, string $subtitle = "", int $fadeIn = -1, int $stay = -1, int $fadeOut = -1){
		$this->setTitleDuration($fadeIn, $stay, $fadeOut);
		if($subtitle !== ""){
			$this->sendTitleText($subtitle, SetTitlePacket::TYPE_SUB_TITLE);
		}
		$this->sendTitleText($title, SetTitlePacket::TYPE_TITLE);
	}

	/**
	 * Adds small text to the user's screen.
	 *
	 * @param string $message
	 */
	public function addActionBarMessage(string $message){
		$this->sendTitleText($message, SetTitlePacket::TYPE_ACTION_BAR);
	}

	/**
	 * Removes the title from the client's screen.
	 */
	public function removeTitles(){
		$pk = new SetTitlePacket();
		$pk->type = SetTitlePacket::TYPE_CLEAR;
		$this->dataPacket($pk);
	}

	/**
	 * Sets the title duration.
	 *
	 * @param int $fadeIn	Title fade-in time in ticks.
	 * @param int $stay		Title stay time in ticks.
	 * @param int $fadeOut Title fade-out time in ticks.
	 */
	public function setTitleDuration(int $fadeIn, int $stay, int $fadeOut){
		if($fadeIn >= 0 and $stay >= 0 and $fadeOut >= 0){
			$pk = new SetTitlePacket();
			$pk->type = SetTitlePacket::TYPE_TIMES;
			$pk->fadeInDuration = $fadeIn;
			$pk->duration = $stay;
			$pk->fadeOutDuration = $fadeOut;
			$this->dataPacket($pk);
		}
	}

	/**
	 * Internal function used for sending titles.
	 *
	 * @param string $title
	 * @param int		$type
	 */
	protected function sendTitleText(string $title, int $type){
		$pk = new SetTitlePacket();
		$pk->type = $type;
		$pk->title = $title;
		$this->dataPacket($pk);
	}

	protected function respawn() : void{
		if($this->server->isHardcore()){
			$this->setBanned(true);
			return;
		}

		$this->server->getPluginManager()->callEvent($ev = new PlayerRespawnEvent($this, $this->getSpawn()));

		$realSpawn = Position::fromObject($ev->getRespawnPosition()->add(0.5, 0, 0.5), $ev->getRespawnPosition()->getLevel());
		$this->teleport($realSpawn);

		$this->setSprinting(false);
		$this->setSneaking(false);

		$this->extinguish();
		$this->setDataProperty(self::DATA_AIR, self::DATA_TYPE_SHORT, 400);
		$this->deadTicks = 0;
		$this->noDamageTicks = 60;

		$this->removeAllEffects();
		$this->setHealth($this->getMaxHealth());
		$this->setFood(20);
		$this->starvationTick = 0;
		$this->foodTick = 0;
		$this->foodUsageTime = 0;

		foreach($this->attributeMap->getAll() as $attr){
			$attr->resetToDefault();
		}

		$this->sendData($this);
		$this->sendData($this->getViewers());

		$this->sendSettings();
		$this->inventory->sendContents($this);
		$this->inventory->sendArmorContents($this);
		$this->offhandInventory->sendContents($this);
		$this->awaitingTeleport = false;

		$this->spawnToAll();
		$this->scheduleUpdate();
	}

	public function findNearPortal(int $x, int $y, int $z): ?Vector3{
		for($xx = -16; $xx < 16; $xx++){
			for($zz = -4; $zz < 4; $zz++){
				if($this->level->getBlockAt($x + $xx, $y, $z + $zz)->getId() === Block::PORTAL){
					return new Vector3($x + $xx, $y, $z + $zz);
				}
			}
		}
		for($zz = -16; $zz < 16; $zz++){
			for($xx = -4; $xx < 4; $xx++){
				if($this->level->getBlockAt($x + $xx, $y, $z + $zz)->getId() === Block::PORTAL){
					return new Vector3($x + $xx, $y, $z + $zz);
				}
			}
		}
		return null;
	}

	public function checkIsLookingAtEndermanHead(){
		foreach($this->getLevel()->getEntities() as $entity){
			if(!$entity instanceof Enderman or $this->distance($entity) > 70){
				continue;
			}

			$horizontal = sqrt(($entity->x - $this->x) ** 2 + ($entity->z - $this->z) ** 2);
			$vertical = $entity->y - $this->y + $entity->getEyeHeight() - 0.5;
			$neededPitch = -atan2($vertical, $horizontal) / M_PI * 180;
			$xDist = $entity->x - $this->x;
			$zDist = $entity->z - $this->z;
			$neededYaw = atan2($zDist, $xDist) / M_PI * 180 - 90;
			if($neededYaw < 0){
				$neededYaw += 360;
			}
			if(abs($this->pitch - $neededPitch) < 5 and abs($this->yaw - $neededYaw) < 5){
				$entity->setLastDamageCause(new EntityDamageByEntityEvent($this, $entity, EntityDamageEvent::CAUSE_CONTACT, 0));
				break;
			}
		}
	}

	/**
	 * Transfers a player to another server.
	 *
	 * @param string $address The IP address or hostname of the destination server
	 * @param int		$port		The destination port, defaults to 19132
	 * @param string $message Message to show in the console when closing the player
	 *
	 * @return bool if transfer was successful.
	 */
	public function transfer(string $address, int $port = 19132, string $message = "transfer") : bool{
		$this->server->getPluginManager()->callEvent($ev = new PlayerTransferEvent($this, $address, $port, $message));
		if(!$ev->isCancelled()){
			$pk = new TransferPacket();
			$pk->address = $ev->getAddress();
			$pk->port = $ev->getPort();
			$this->directDataPacket($pk);
			$this->close("", $ev->getMessage(), false);

			return true;
		}

		return false;
	}

	public function sendMessage(TextContainer|string $message){
		if($message instanceof TranslationContainer) {
			$this->sendTranslation($message->getText(), $message->getParameters());
			return;
		}
		if($message instanceof TextContainer) {
			$message = $message->getText();
		}
		$this->messageQueue[] = $this->server->getLanguage()->translateString($message);
	}

	/**
	 * @param			 $message
	 * @param array $parameters
	 *
	 * @return bool
	 */
	public function sendTranslation($message, array $parameters = []){
		$pk = new TextPacket();
		if(!$this->server->isLanguageForced()){
			$pk->type = TextPacket::TYPE_TRANSLATION;
			$pk->message = $this->server->getLanguage()->translateString($message, $parameters, "pocketmine.");
			foreach($parameters as $i => $p){
				$parameters[$i] = $this->server->getLanguage()->translateString($p, $parameters, "pocketmine.");
			}
			$pk->parameters = $parameters;
		}else{
			$pk->type = TextPacket::TYPE_RAW;
			$pk->message = $this->server->getLanguage()->translateString($message, $parameters);
		}

		$ev = new PlayerTextPreSendEvent($this, $pk->message, PlayerTextPreSendEvent::TRANSLATED_MESSAGE);
		$this->server->getPluginManager()->callEvent($ev);
		if(!$ev->isCancelled()){
			$this->dataPacket($pk);
		}
	}

	/**
	 * @param				$message
	 * @param string $subtitle
	 *
	 * @return bool
	 */
	public function sendPopup($message, $subtitle = ""){
		$ev = new PlayerTextPreSendEvent($this, $message, PlayerTextPreSendEvent::POPUP);
		$this->server->getPluginManager()->callEvent($ev);
		if(!$ev->isCancelled()){
			$pk = new TextPacket();
			$pk->type = TextPacket::TYPE_POPUP;
			$pk->source = $ev->getMessage();
			$pk->message = $subtitle;
			$this->dataPacket($pk);
			return true;
		}
		return false;
	}

	/**
	 * @param $message
	 *
	 * @return bool
	 */
	public function sendTip($message){
		$ev = new PlayerTextPreSendEvent($this, $message, PlayerTextPreSendEvent::TIP);
		$this->server->getPluginManager()->callEvent($ev);
		if(!$ev->isCancelled()){
			$pk = new TextPacket();
			$pk->type = TextPacket::TYPE_TIP;
			$pk->message = $ev->getMessage();
			$this->dataPacket($pk);
			return true;
		}
		return false;
	}

	/**
	 * Send a title text or/and with/without a sub title text to a player
	 *
	 * @param				$title
	 * @param string $subtitle
	 * @param int		$fadein
	 * @param int		$fadeout
	 * @param int		$duration
	 *
	 * @return bool
	 */
	public function sendTitle($title, $subtitle = "", $fadein = 20, $fadeout = 20, $duration = 5): void{
		$this->addTitle($title, $subtitle, $fadein, $duration, $fadeout);
	}

	/**
	 * Note for plugin developers: use kick() with the isAdmin
	 * flag set to kick without the "Kicked by admin" part instead of this method.
	 *
	 * @param string $message Message to be broadcasted
	 * @param string $reason	Reason showed in console
	 * @param bool	 $notify
	 */
	public final function close($message = "", string $reason = "generic reason", bool $notify = true){
		if($this->connected and !$this->closed){
			if($notify and strlen($reason) > 0){
				$pk = new DisconnectPacket();
				$pk->message = $reason;
				$this->directDataPacket($pk);
			}

			$this->cleanupFloatingTexts();
			if($this->linkedEntity instanceof Vehicle){
				$this->linkedEntity->dismount($this);
			}

			if($this->fishingHook instanceof FishingHook){
				$this->fishingHook->close();
				$this->fishingHook = null;
			}

			$this->removeEffect(Effect::HEALTH_BOOST);

			$this->interface->close($this->sessionId, $notify ? $reason : "");
			$this->connected = false;

			$this->server->getPluginManager()->unsubscribeFromPermission(Server::BROADCAST_CHANNEL_USERS, $this);
			$this->server->getPluginManager()->unsubscribeFromPermission(Server::BROADCAST_CHANNEL_ADMINISTRATIVE, $this);

			$this->stopSleep();

			if($this->spawned){
				$this->server->getPluginManager()->callEvent($ev = new PlayerQuitEvent($this, $message, true));
				if(isset($ev) and $this->username != "" and $ev->getQuitMessage() != ""){
					if($this->server->playerMsgType === Server::PLAYER_MSG_TYPE_MESSAGE) $this->server->broadcastMessage($ev->getQuitMessage());
						elseif($this->server->playerMsgType === Server::PLAYER_MSG_TYPE_TIP) $this->server->broadcastTip(str_replace("@player", $this->getName(), $this->server->playerLogoutMsg));
						elseif($this->server->playerMsgType === Server::PLAYER_MSG_TYPE_POPUP) $this->server->broadcastPopup(str_replace("@player", $this->getName(), $this->server->playerLogoutMsg));
				}

				if ($this->getFloatingInventory() instanceof FloatingInventory) {
					foreach ($this->getFloatingInventory()->getContents() as $craftingItem) {
						$this->inventory->addItem($craftingItem);
					}
					$this->getFloatingInventory()->clearAll();
				}

				if($ev->getAutoSave()){
					$this->save();
				}
			}

			if($this->isValid()){
					foreach($this->usedChunks as $index => $d){
						Level::getXZ($index, $chunkX, $chunkZ);
						$this->getLevel()->unregisterChunkLoader($this, $chunkX, $chunkZ);
						foreach($this->getLevel()->getChunkEntities($chunkX, $chunkZ) as $entity){
							$entity->despawnFrom($this);
						}
						unset($this->usedChunks[$index]);
				}
			}
			
			$this->usedChunks = [];
			$this->loadQueue = [];

			if($this->loggedIn){
					foreach($this->server->getOnlinePlayers() as $player){
						if(!$player->canSee($this)){
							$player->showPlayer($this);
					}
				}
				$this->hiddenPlayers = [];
			}

			$this->removeAllWindows(true);
			$this->windows = [];
			$this->windowIndex = [];

			if($this->constructed){
				parent::close();
			}
			$this->spawned = false;

			if($this->loggedIn){
				$this->loggedIn = false;
				$this->server->removeOnlinePlayer($this);
			}

			$this->server->removePlayer($this);

			$this->server->getLogger()->info($this->getServer()->getLanguage()->translateString("pocketmine.player.logOut", [
				TextFormat::AQUA . $this->getName() . TextFormat::WHITE,
				$this->ip,
				$this->port,
				$this->getServer()->getLanguage()->translateString($reason)
			]));

			$this->spawnPosition = null;

			if($this->perm !== null){
					$this->perm->clearPermissions();
					$this->perm = null;
				}

				$this->transactionQueue = null;

			if($this->server->dserverConfig["enable"] and $this->server->dserverConfig["queryAutoUpdate"]) $this->server->updateQuery();
		}
	}

	/**
	 * @return mixed[]
	 */
	public function __debugInfo(){
		return [];
	}

	public function canSaveWithChunk() : bool{
		return false;
	}

	/**
	 * @return SimpleTransactionQueue
	 */
	/*public function getTransactionQueue() : SimpleTransactionQueue{
		//Is creating the transaction queue ondemand a good idea? I think only if it's destroyed afterwards. hmm...
		if($this->transactionQueue === null){
			//Potential for crashes here if a plugin attempts to use this, say for an NPC plugin or something...
			$this->transactionQueue = new SimpleTransactionQueue($this);
		}
		return $this->transactionQueue;
	}*/

	public function setCanSaveWithChunk(bool $value) : void{
		throw new \BadMethodCallException("Players can't be saved with chunks");
	}

	/**
	 * Handles player data saving
	 */
	public function save(){
		if($this->closed){
			throw new \InvalidStateException("Tried to save closed player");
		}

		parent::saveNBT();

		if($this->isValid()){
			$this->namedtag->Level = new StringTag("Level", $this->getLevel()->getFolderName());
		}

		if($this->hasValidSpawnPosition()){
			$this->namedtag["SpawnLevel"] = $this->spawnPosition->getLevel()->getFolderName();
			$this->namedtag["SpawnX"] = $this->spawnPosition->getFloorX();
			$this->namedtag["SpawnY"] = $this->spawnPosition->getFloorY();
			$this->namedtag["SpawnZ"] = $this->spawnPosition->getFloorZ();

			if(!$this->isAlive()){
				//hack for respawn after quit
				$this->namedtag->setTag(new ListTag("Pos", [
					new DoubleTag("", $this->spawnPosition->x),
					new DoubleTag("", $this->spawnPosition->y),
					new DoubleTag("", $this->spawnPosition->z)
				]));
			}
		}

		foreach($this->achievements as $achievement => $status){
			$this->namedtag->Achievements[$achievement] = new ByteTag($achievement, $status ? 1 : 0);
		}

		$this->namedtag["playerGameType"] = $this->gamemode;
		$this->namedtag["lastPlayed"] = new LongTag("lastPlayed", floor(microtime(true) * 1000));
		$this->namedtag["Health"] = new ShortTag("Health", $this->getHealth());
		$this->namedtag["MaxHealth"] = new ShortTag("MaxHealth", $this->getMaxHealth());

		if($this->username != ""){
			$this->server->saveOfflinePlayerData($this->username, $this->namedtag);
		}
	}

	/**
	 * Gets the username
	 *
	 * @return string
	 */
	public function getName(): string{
		return $this->username;
	}

	public function getNickName($realNick = false){
		if($realNick === false and $this->fakeusername !== "") {
				return $this->fakeusername;
		}elseif($realNick === true and $this->fakeusername !== ""){
			 return "{$this->username}({$this->fakeusername})";
		}elseif($this->fakeusername !== ""){
			return $this->fakeusername;
		}
		return $this->username;
	}

	public function getFakeName(): string{
		return $this->fakeusername;
	}

	public function setNickName(string $name){
		$this->fakeusername = $name;
	}

	public function kill(){
		if(!$this->spawned){
			return;
		}

		parent::kill();

		$this->sendRespawnPacket($this->getSpawn());
	}

	protected function callDeathEvent(){
		$message = "death.attack.generic";

		$params = [
			$this->getDisplayName()
		];

		$cause = $this->getLastDamageCause();

		switch($cause === null ? EntityDamageEvent::CAUSE_CUSTOM : $cause->getCause()){
			case EntityDamageEvent::CAUSE_ENTITY_ATTACK:
				if($cause instanceof EntityDamageByEntityEvent){
					$e = $cause->getDamager();
					if($e instanceof Player){
						$message = "death.attack.player";
						$params[] = $e->getDisplayName();
						break;
					}elseif($e instanceof Living){
						$message = "death.attack.mob";
						$params[] = $e->getNameTag() !== "" ? $e->getNameTag() : $e->getName();
						break;
					}else{
						$params[] = "Unknown";
					}
				}
				break;
			case EntityDamageEvent::CAUSE_PROJECTILE:
				if($cause instanceof EntityDamageByEntityEvent){
					$e = $cause->getDamager();
					if($e instanceof Player){
						$message = "death.attack.arrow";
						$params[] = $e->getDisplayName();
					}elseif($e instanceof Living){
						$message = "death.attack.arrow";
						$params[] = $e->getNameTag() !== "" ? $e->getNameTag() : $e->getName();
						break;
					}else{
						$params[] = "Unknown";
					}
				}
				break;
			case EntityDamageEvent::CAUSE_SUICIDE:
				$message = "death.attack.generic";
				break;
			case EntityDamageEvent::CAUSE_VOID:
				$message = "death.attack.outOfWorld";
				break;
			case EntityDamageEvent::CAUSE_FALL:
				if($cause instanceof EntityDamageEvent){
					if($cause->getFinalDamage() > 2){
						$message = "death.fell.accident.generic";
						break;
					}
				}
				$message = "death.attack.fall";
				break;

			case EntityDamageEvent::CAUSE_SUFFOCATION:
				$message = "death.attack.inWall";
				break;

			case EntityDamageEvent::CAUSE_LAVA:
				$message = "death.attack.lava";
				break;

			case EntityDamageEvent::CAUSE_FIRE:
				$message = "death.attack.onFire";
				break;

			case EntityDamageEvent::CAUSE_FIRE_TICK:
				$message = "death.attack.inFire";
				break;

			case EntityDamageEvent::CAUSE_DROWNING:
				$message = "death.attack.drown";
				break;

			case EntityDamageEvent::CAUSE_CONTACT:
				if($cause instanceof EntityDamageByBlockEvent){
					if($cause->getDamager()->getId() === Block::CACTUS){
						$message = "death.attack.cactus";
					}
				}
				break;

			case EntityDamageEvent::CAUSE_BLOCK_EXPLOSION:
			case EntityDamageEvent::CAUSE_ENTITY_EXPLOSION:
				if($cause instanceof EntityDamageByEntityEvent){
					$e = $cause->getDamager();
					if($e instanceof Player){
						$message = "death.attack.explosion.player";
						$params[] = $e->getDisplayName();
					}elseif($e instanceof Living){
						$message = "death.attack.explosion.player";
						$params[] = $e->getNameTag() !== "" ? $e->getNameTag() : $e->getName();
						break;
					}
				}else{
					$message = "death.attack.explosion";
				}
				break;

			case EntityDamageEvent::CAUSE_MAGIC:
				$message = "death.attack.magic";
				break;

						default:
				break;
		}

		$ev = new PlayerDeathEvent($this, $this->getDrops(), new TranslationContainer($message, $params));
		$ev->setKeepInventory($this->server->keepInventory);
		$ev->setKeepExperience($this->server->keepExperience);
		$this->server->getPluginManager()->callEvent($ev);

		if(!$ev->getKeepInventory()){
			foreach($ev->getDrops() as $item){
				$this->getLevel()->dropItem($this, $item);
			}

			if($this->floatingInventory !== null){
				$this->floatingInventory->clearAll();
			}

			if($this->inventory !== null){
				$this->inventory->clearAll();
			}

			if($this->offhandInventory !== null){
					$this->offhandInventory->clearAll();
						}
		}

		if($this->server->expEnabled and !$ev->getKeepExperience()){
			$exp = min(91, $this->getTotalXp()); //Max 7 levels of exp dropped
			$this->getLevel()->spawnXPOrb($this->add(0, 0.2, 0), $exp);
			$this->setTotalXp(0, true);
		}

		if($ev->getDeathMessage() != ""){
			$this->server->broadcast($ev->getDeathMessage(), Server::BROADCAST_CHANNEL_USERS);
		}

		$this->setHealth(0);
	}

	public function setHealth(float $amount): void{
		parent::setHealth($amount);
		if($this->spawned){
			$this->foodTick = 0;
			$this->getAttributeMap()->getAttribute(Attribute::HEALTH)->setMaxValue($this->getMaxHealth())->setValue($amount, true);
		}
	}

	/**
	 * @param float						 $damage
	 * @param EntityDamageEvent $source
	 *
	 * @return bool
	 */
	public function attack(EntityDamageEvent $source): bool{
		if(!$this->isAlive()){
			return false;
		}

		if($this->isCreative()
			and $source->getCause() !== EntityDamageEvent::CAUSE_SUICIDE
			and $source->getCause() !== EntityDamageEvent::CAUSE_VOID
		){
			$source->setCancelled();
		}elseif($this->allowFlight and $source->getCause() === EntityDamageEvent::CAUSE_FALL){
			$source->setCancelled();
		}

		parent::attack($source);

		if($source->isCancelled()){
			return false;
		}elseif($this->getLastDamageCause() === $source and $this->spawned){
			$pk = new EntityEventPacket();
			$pk->eid = $this->id;
			$pk->event = EntityEventPacket::HURT_ANIMATION;
			$this->dataPacket($pk);

			$this->exhaust(0.3, PlayerExhaustEvent::CAUSE_DAMAGE);
		}
		return true;
	}

	public function getOffsetPosition(Vector3 $vector3) : Vector3{
		$result = parent::getOffsetPosition($vector3);
		$result->y += 0.001; //Hack for MCPE falling underground for no good reason (TODO: find out why it's doing this)
		return $result;
	}

	public function checkChunks(){
		if($this->chunk === null or $this->chunk->getX() !== $this->getFloorX() >> 4 or $this->chunk->getZ() !== $this->getFloorZ() >> 4){
			if($this->chunk !== null){
				$this->chunk->removeEntity($this);
			}
			$this->chunk = $this->getLevel()->getChunk($this->getFloorX() >> 4, $this->getFloorZ() >> 4, true);

			if(!$this->justCreated){
				$newChunk = $this->getLevel()->getViewersForPosition($this);
				unset($newChunk[$this->getLoaderId()]);

				foreach($this->hasSpawned as $player){
					if(!isset($newChunk[$player->getLoaderId()])){
						$this->despawnFrom($player);
					}else{
						unset($newChunk[$player->getLoaderId()]);
					}
				}

				foreach($newChunk as $player){
					$this->spawnTo($player);
				}
			}

			$this->chunk->addEntity($this);
		}
	}

	public function sendPosition(Vector3 $pos, float $yaw = null, float $pitch = null, int $mode = MovePlayerPacket::MODE_NORMAL, array $targets = null){
		$yaw = $yaw ?? $this->yaw;
		$pitch = $pitch ?? $this->pitch;

		$fix = $this->getOffsetPosition($pos);

		$pk = new MovePlayerPacket();
		$pk->eid = $this->getId();
		$pk->x = $fix->x;
		$pk->y = $fix->y;
		$pk->z = $fix->z;
		$pk->bodyYaw = $yaw;
		$pk->pitch = $pitch;
		$pk->yaw = $yaw;
		$pk->mode = $mode;
		$pk->onGround = $this->onGround;

		$this->ySize = 0;
		if($mode !== MovePlayerPacket::MODE_TELEPORT){
			$this->forceMoveSync = $pos->asVector3();
		}else{
			$this->forceMoveSync = null;
		}

		if($targets !== null){
			$this->server->broadcastPacket($targets, $pk);
		}else{
			$this->dataPacket($pk);
		}
	}

	/**
	 * {@inheritdoc}
	 */
	public function teleport(Vector3 $pos, float|null $yaw = null, float|null $pitch = null) : bool{
		if(parent::teleport($pos, $yaw, $pitch)){

			$this->removeAllWindows();

			$this->sendPosition($this, $this->yaw, $this->pitch, MovePlayerPacket::MODE_TELEPORT);
			$this->sendPosition($this, $this->yaw, $this->pitch, MovePlayerPacket::MODE_TELEPORT, $this->getViewers());

			$this->spawnToAll();

			$this->resetFallDistance();
			$this->nextChunkOrderRun = 0;
			if($this->spawnChunkLoadCount !== -1){
				$this->spawnChunkLoadCount = 0;
			}
			$this->stopSleep();

			//TODO: workaround for player last pos not getting updated
			//Entity::updateMovement() normally handles this, but it's overridden with an empty function in Player
			$this->resetLastMovements();

			return true;
		}

		return false;
	}

	/**
	 * @return void
	 */
	protected function addDefaultWindows(){
		$this->addWindow($this->getInventory(), 0, true);
		$this->addWindow($this->getOffhandInventory(), 119, true);

		//TODO: more windows
	}

	/**
	 * Returns the window ID which the inventory has for this player, or -1 if the window is not open to the player.
	 */
	public function getWindowId(Inventory $inventory) : int{
		return $this->windows[spl_object_id($inventory)] ?? -1;
	}

	/**
	 * Returns the inventory window open to the player with the specified window ID, or null if no window is open with
	 * that ID.
	 *
	 * @return Inventory|null
	 */
	public function getWindow(int $windowId){
		return $this->windowIndex[$windowId] ?? null;
	}

	/**
	 * Opens an inventory window to the player. Returns the ID of the created window, or the existing window ID if the
	 * player is already viewing the specified inventory.
	 *
	 * @param int|null	$forceId Forces a special ID for the window
	 * @param bool			$isPermanent Prevents the window being removed if true.
	 *
	 * @throws \InvalidArgumentException if a forceID which is already in use is specified
	 * @throws \InvalidStateException if trying to add a window without forceID when no slots are free
	 */
	public function addWindow(Inventory $inventory, int $forceId = null, bool $isPermanent = false) : int{
		if(($id = $this->getWindowId($inventory)) !== -1){
			return $id;
		}

		if($forceId === null){
			$cnt = $this->windowCnt;
			do{
				$cnt = max(2, ($cnt + 1) % 99);//TODO: check
				//$cnt = max(1, ($cnt + 1) % 90); //2, 99
				if($cnt === $this->windowCnt){ //wraparound, no free slots
					throw new \InvalidStateException("No free window IDs found");
				}
			}while(isset($this->windowIndex[$cnt]));
			$this->windowCnt = $cnt;
		}else{
			$cnt = $forceId;
			if(isset($this->windowIndex[$cnt])){
				throw new \InvalidArgumentException("Requested force ID $forceId already in use");
			}
		}

		$this->windowIndex[$cnt] = $inventory;
		$this->windows[spl_object_id($inventory)] = $cnt;
		if($inventory->open($this)){
			if($isPermanent){
				$this->permanentWindows[$cnt] = true;
			}
			return $cnt;
		}else{
			$this->removeWindow($inventory);

			return -1;
		}
	}

	/**
	 * Removes an inventory window from the player.
	 *
	 * @param bool			$force Forces removal of permanent windows such as normal inventory, cursor
	 *
	 * @return void
	 * @throws \InvalidArgumentException if trying to remove a fixed inventory window without the `force` parameter as true
	 */
	public function removeWindow(Inventory $inventory, bool $force = false){
		$id = $this->windows[$hash = spl_object_id($inventory)] ?? null;

		if($id !== null and !$force and isset($this->permanentWindows[$id])){
			throw new \InvalidArgumentException("Cannot remove fixed window $id (" . get_class($inventory) . ") from " . $this->getName());
		}

		if($id !== null){
			$this->server->getPluginManager()->callEvent(new InventoryCloseEvent($inventory, $this));
			$inventory->close($this);
			unset($this->windows[$hash], $this->windowIndex[$id], $this->permanentWindows[$id]);
		}
	}

	/**
	 * Removes all inventory windows from the player. By default this WILL NOT remove permanent windows.
	 *
	 * @param bool $removePermanentWindows Whether to remove permanent windows.
	 *
	 * @return void
	 */
	public function removeAllWindows(bool $removePermanentWindows = false){
		foreach($this->windowIndex as $id => $window){
			if(!$removePermanentWindows and isset($this->permanentWindows[$id])){
				continue;
			}

			$this->removeWindow($window, $removePermanentWindows);
		}
	}

	/**
	 * @return void
	 */
	protected function sendAllInventories(){
		foreach($this->windowIndex as $id => $inventory){
			$inventory->sendContents($this);
		}
	}

	public function setMetadata(string $metadataKey, MetadataValue $newMetadataValue){
		$this->server->getPlayerMetadata()->setMetadata($this, $metadataKey, $newMetadataValue);
	}

	public function getMetadata(string $metadataKey){
		return $this->server->getPlayerMetadata()->getMetadata($this, $metadataKey);
	}

	public function hasMetadata(string $metadataKey) : bool{
		return $this->server->getPlayerMetadata()->hasMetadata($this, $metadataKey);
	}

	public function removeMetadata(string $metadataKey, Plugin $owningPlugin){
		$this->server->getPlayerMetadata()->removeMetadata($this, $metadataKey, $owningPlugin);
	}

	public function onChunkChanged(Chunk $chunk){
		$hasSent = $this->usedChunks[$hash = Level::chunkHash($chunk->getX(), $chunk->getZ())] ?? false;
		if($hasSent){
			$this->usedChunks[$hash] = false;
			$this->nextChunkOrderRun = 0;
		}
	}

	/**
	 * @param Chunk $chunk
	 */
	public function onChunkLoaded(Chunk $chunk){

	}

	/**
	 * @param Chunk $chunk
	 */
	public function onChunkPopulated(Chunk $chunk){

	}

	/**
	 * @param Chunk $chunk
	 */
	public function onChunkUnloaded(Chunk $chunk){

	}

	/**
	 * @param Vector3 $block
	 */
	public function onBlockChanged(Vector3 $block){

	}

	/**
	 * @return int|null
	 */
	public function getLoaderId(){
		return $this->loaderId;
	}

	/**
	 * @return bool
	 */
	public function isLoaderActive(){
		return $this->isConnected();
	}

	/**
	 * @param Effect $effect
	 *
	 * @return bool|void
	 * @internal param $Effect
	 */
	public function addEffect(Effect $effect){//Overwrite
		if($effect->isBad() && $this->isCreative()){
			return;
		}

		parent::addEffect($effect);
	}

	/**
	 * Gets client's language
	 *
	 * @return string
	 */
	public function getLanguageCode(): string{
		return $this->languageCode;
	}

	/**
	 * @return string
	 */
	public function getLowerCaseName() : string{
		return $this->iusername;
	}
}
