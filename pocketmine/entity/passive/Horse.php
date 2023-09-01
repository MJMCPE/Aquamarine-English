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
 * @link https://github.com/MaruselPlay/Aquamarine-Private
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\entity\passive;

use pocketmine\event\entity\{EntityDamageByEntityEvent, EntityDamageEvent, EntityRegainHealthEvent, EntityRideEvent};
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\Item as ItemItem;
use pocketmine\Player;
use pocketmine\inventory\{entity\HorseInventory, InventoryHolder};
use pocketmine\level\Level;
use pocketmine\block\Block;
use pocketmine\nbt\tag\{CompoundTag, IntTag, ByteTag, FloatTag};
use pocketmine\entity\{Attribute, Rideable, Entity, Living, utils\HorseVariant};
use pocketmine\network\mcpe\protocol\{AddEntityPacket, EntityEventPacket, MobArmorEquipmentPacket, SetEntityLinkPacket, UpdateAttributesPacket};

class Horse extends Passive implements Rideable, InventoryHolder{
	const NETWORK_ID = self::HORSE;

	public const FOOD = [
		ItemItem::SUGAR => 1,
		ItemItem::WHEAT => 2,
		ItemItem::APPLE => 3,
		ItemItem::GOLDEN_CARROT => 4,
		ItemItem::GOLDEN_APPLE => 10,
		Block::HAY_BALE => 20,
	];

	public float $width = 1;
	public float $height = 1.6;

	private float $jumpStrength = 0;
	private float $movementSpeed = 0;
	private bool $saddled = false;
	private HorseInventory $inventory;

	public function __construct(Level $level, CompoundTag $nbt){
		$this->inventory = new HorseInventory($this);
		parent::__construct($level, $nbt);
	}

	public function getName(): string{
		return "Horse";
	}

	public function canEat(ItemItem $item): bool{
		return isset(self::FOOD[$item->getId()]) and (!$this->isTamed() or $this->getHealth() < $this->getMaxHealth());
	}

	public function onUpdate(int $currentTick): bool{
		if($this->linkedEntity !== null){
			$this->linkedEntity->resetFallDistance();
			$this->updateMovement();
			return Living::onUpdate($currentTick);
		}
		return parent::onUpdate($currentTick);
	}

	public function eat(ItemItem $item){
		if(!isset(self::FOOD[$item->getId()])){
			return;
		}

		$amount = self::FOOD[$item->getId()];
		$event = new EntityRegainHealthEvent($this, $amount, EntityRegainHealthEvent::CAUSE_EATING);

		if(!$event->isCancelled()){
			$pk = new EntityEventPacket();
			$pk->eid = $this->getId();
			$pk->event = EntityEventPacket::EATING_ITEM;
			$pk->data = $item->getId();

			$this->broadcastPacketToViewers($pk);
			$this->heal($amount, $event);
		}
	}

	public function initEntity(){
		if(!isset($this->namedtag->MaxHealth)){
			$this->namedtag->MaxHealth = new IntTag("MaxHealth", mt_rand(15, 30));
		}
		$this->setMaxHealth((int) $this->namedtag["MaxHealth"]);
		parent::initEntity();

		if(!isset($this->namedtag->IsSaddled)){
			$this->namedtag->IsSaddled = new ByteTag("IsSaddled", 0);
		}
		if(!isset($this->namedtag->ArmorId)){
			$this->namedtag->ArmorId = new IntTag("ArmorId", 0);
		}
		if(!isset($this->namedtag->Variant)){
			$this->namedtag->Variant = new IntTag("Variant", HorseVariant::getRandomColor());
		}
		if(!isset($this->namedtag->JumpStrength)){
			$this->namedtag->JumpStrength = new FloatTag("JumpStrength", mt_rand(4, 10) / 10);
		}
		if(!isset($this->namedtag->MovementSpeed)){
			$this->namedtag->MovementSpeed = new FloatTag("MovementSpeed", mt_rand(1125, 3365) / 10000);
		}
		$isSaddled = (bool) $this->namedtag["IsSaddled"];

		$this->setTamed(true);
		$this->inventory->setSaddled($isSaddled);
		$this->setSaddledDataFlags($isSaddled);
		$this->inventory->setChestPlate(ItemItem::get((int) $this->namedtag["ArmorId"]));
		$this->setVariant((int) $this->namedtag["Variant"]);
		$this->setJumpStrength((float) $this->namedtag["JumpStrength"]);
		$this->setMovementSpeed((float) $this->namedtag["MovementSpeed"]);
	}

	public function saveNBT(){
		parent::saveNBT();

		$this->namedtag->IsSaddled = new ByteTag("IsSaddled", $this->isSaddled());
		$this->namedtag->ArmorId = new IntTag("ArmorId", $this->inventory->getChestPlate()->getId());
		$this->namedtag->Variant = new IntTag("Variant", $this->getVariant());
		$this->namedtag->MaxHealth = new IntTag("MaxHealth", $this->getMaxHealth());
		$this->namedtag->JumpStrength = new FloatTag("JumpStrength", $this->jumpStrength);
		$this->namedtag->MovementSpeed = new FloatTag("MovementSpeed", $this->movementSpeed);
	}

	protected function addAttributes(){
		$this->attributeMap->addAttribute(Attribute::getAttribute(Attribute::ABSORPTION));
		$this->attributeMap->addAttribute(Attribute::getAttribute(Attribute::HEALTH)->setMinValue(0)->setMaxValue(30));
		$this->attributeMap->addAttribute(Attribute::getAttribute(Attribute::MOVEMENT_SPEED));
		$this->attributeMap->addAttribute(Attribute::getAttribute(Attribute::HORSE_JUMP_STRENGTH));
		parent::addAttributes();
	}

	public function getInventory(): HorseInventory{
		return $this->inventory;
	}

	public function setMaxHealth(int $amount){
		parent::setMaxHealth($amount);

		$attr = $this->attributeMap->getAttribute(Attribute::HEALTH);
		if($attr !== null){
			$attr->setMaxValue($amount);
			if($this->linkedEntity instanceof Player) {
				$this->syncAttributes($this->linkedEntity);
			}
		}
	}

	public function setHealth($amount){
		parent::setHealth($amount);

		$attr = $this->attributeMap->getAttribute(Attribute::HEALTH);
		if($attr !== null){
			$attr->setValue($amount, true);
			if($this->linkedEntity instanceof Player){
				$this->syncAttributes($this->linkedEntity);
			}
		}
	}

	public function mount(Entity $rider){
		if($rider instanceof Player){
			$this->syncAttributes($rider);
		}
    $rider->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_RIDING, true);
    $rider->setDataProperty(self::DATA_RIDER_SEAT_POSITION, self::DATA_TYPE_VECTOR3F, [0, 2.32001, -0.2]);

    $pk = SetEntityLinkPacket::create($this->getId(), $rider->getId(), SetEntityLinkPacket::TYPE_RIDE);
    $this->broadcastPacketToViewers($pk);
    $this->linkedEntity = $rider;
    $rider->linkedEntity = $this;
  }

  public function dismount(Entity $rider){
    $rider->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_RIDING, false);

    $pk = SetEntityLinkPacket::create($this->getId(), $rider->getId(), SetEntityLinkPacket::TYPE_REMOVE);
    $this->broadcastPacketToViewers($pk);
    $this->linkedEntity = null;
    $rider->linkedEntity = null;
  }

	public function getMovementSpeed(): float{
		return $this->movementSpeed;
	}

	public function setMovementSpeed(float $movementSpeed){
		$this->movementSpeed = $movementSpeed;

		$attr = $this->attributeMap->getAttribute(Attribute::MOVEMENT_SPEED);
		if($attr !== null){
			$attr->setValue($movementSpeed, true);
			if($this->linkedEntity instanceof Player){
				$this->syncAttributes($this->linkedEntity);
			}
		}
	}

	public function getJumpStrength(): float{
		return $this->jumpStrength;
	}

	public function setJumpStrength(float $jumpStrength){
		$this->jumpStrength = $jumpStrength;
		$this->jumpVelocity = $jumpStrength;

		$attr = $this->attributeMap->getAttribute(Attribute::HORSE_JUMP_STRENGTH);
		if($attr !== null){
			$attr->setValue($jumpStrength, true);
			if($this->linkedEntity instanceof Player){
				$this->syncAttributes($this->linkedEntity);
			}
		}
	}

	public function isSaddled(): bool{
		return $this->getDataFlag(self::DATA_FLAGS, self::DATA_FLAG_SADDLED);
	}

	public function setSaddledDataFlags(bool $value){
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_SADDLED, $value);
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_WASD_CONTROLLED, $value);
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_CAN_POWER_JUMP, $value);
	}

	public function isTamed(): bool{
		return $this->getDataFlag(self::DATA_FLAGS, self::DATA_FLAG_SADDLED);
	}

	public function setTamed(bool $value){
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_TAMED, $value);
	}

	public function getVariant(): int{
		return $this->getDataProperty(self::DATA_VARIANT);
	}

	public function setVariant(int $color){
		$this->setDataProperty(self::DATA_VARIANT, self::DATA_TYPE_INT, $color);
	}

	public function spawnTo(Player $player): void{
		$player->dataPacket(
			AddEntityPacket::create(
				$this->getId(),
				self::NETWORK_ID,
				$this,
				$this->getMotion(),
				$this->yaw,
				$this->pitch,
				$this->dataProperties,
			),
		);
		$this->syncChestPlate([$player]);
		parent::spawnTo($player);
	}

	public function syncChestPlate(?array $players = null){
		$pk = new MobArmorEquipmentPacket();
		$pk->eid = $this->getId();
		$pk->slots = [
			ItemItem::get(0),
			ItemItem::get($this->getInventory()->getChestPlate()->getId()),
			ItemItem::get(0),
			ItemItem::get(0)
		];
		foreach ($players ?? $this->level->getPlayers() as $player) {
			$player->dataPacket($pk);
		}
	}

	private function syncAttributes(Player $player){
		$entries = $this->attributeMap->getAll();
		if(count($entries) > 0){
			$pk = new UpdateAttributesPacket();
			$pk->entityId = $this->id;
			$pk->entries = $entries;
			$player->dataPacket($pk);
		}
	}

	public function onInteract(Player $player, ItemItem $item){
		if($this->canEat($item)){
			$this->eat($item);
		}elseif($player->isSneaking()){
			if($target->isTamed()){
				$this->player->addWindow($target->getInventory());
			}
		}else{
			if(!$this->linkedEntity){
				$player->getServer()->getPluginManager()->callEvent($event = new EntityRideEvent($this, $player));
				if(!$event->isCancelled()){
					$this->mount($player);
				}
			}
		}
		parent::onInteract($player, $item);
	}

	public function getXpDropAmount(): int{
    return mt_rand(0, 3);
  }

	public function getDrops(): array{
		$cause = $this->lastDamageCause;
		$lootingL = 0;
		if($cause instanceof EntityDamageByEntityEvent){
			$damager = $cause->getDamager();
			if($damager instanceof Player){
				$lootingL = $damager->getInventory()->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
			}
		}

		$drops[] = ItemItem::get(ItemItem::LEATHER, 0, mt_rand(0, 2 + $lootingL));
		return $drops;
	}
}
