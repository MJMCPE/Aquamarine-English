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

namespace pocketmine\entity;

use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\inventory\entity\MinecartChestInventory;
use pocketmine\inventory\InventoryHolder;
use pocketmine\level\Level;
use pocketmine\nbt\tag\{ListTag, CompoundTag, IntTag, StringTag};
use pocketmine\network\mcpe\protocol\types\InventoryNetworkIds;
use pocketmine\Player;
use pocketmine\item\Item as ItemItem;
use pocketmine\block\BlockIds;
use pocketmine\item\ItemIds;
use pocketmine\nbt\NBT;

class MinecartChest extends Minecart implements InventoryHolder{
	public const int NETWORK_ID = self::CHEST_MINECART;

	public ?MinecartChestInventory $inventory = null;
 
	public function __construct(Level $level, CompoundTag $nbt){
		$this->inventory = new MinecartChestInventory($this); 
		parent::__construct($level, $nbt);
		
		if(!isset($this->namedtag->Items) or !($this->namedtag->Items instanceof ListTag)){
			$this->namedtag->Items = new ListTag("Items", []);
			$this->namedtag->Items->setTagType(NBT::TAG_Compound);
		}
		for($i = 0; $i < $this->getSize(); ++$i){
			$this->inventory->setItem($i, $this->getItem($i), false);
		}
		if($this->hasName()){
			$this->setNameTag($this->getName());
		}
		$this->setDataProperty(self::DATA_CONTAINER_TYPE, self::DATA_TYPE_BYTE, InventoryNetworkIds::MINECART_CHEST);
		$this->setDataProperty(self::DATA_CONTAINER_BASE_SIZE, self::DATA_TYPE_INT, $this->getSize());
	}

	public function getSize(): int{
		return 27;
	}

	public function close(): void{
		if(!$this->closed){
			$this->inventory->removeAllViewers(true);
			$this->inventory = null;
			parent::close();
		}
	}

	public function saveNBT(): void{
		parent::saveNBT();
		$this->namedtag->Items = new ListTag("Items", []);
		$this->namedtag->Items->setTagType(NBT::TAG_Compound);
		for($index = 0; $index < $this->getSize(); ++$index){
			$this->setItem($index, $this->inventory->getItem($index));
		}
	}

	public function getInventory(): MinecartChestInventory{
		return $this->inventory;
	}

	/**
	 * @return string
	 */
	public function getName(): string{
		return isset($this->namedtag->CustomName) ? $this->namedtag->CustomName->getValue() : "Minecart Chest";
	}

	/**
	 * @return bool
	 */
	public function hasName(): bool{
		return isset($this->namedtag->CustomName);
	}

	public function setName(string $str): void{
		if($str === ""){
			unset($this->namedtag->CustomName);
			return;
		}

		$this->namedtag->CustomName = new StringTag("CustomName", $str);
	}

	public function getType(): int{
		return self::TYPE_CHEST;
	}

	public function getDrops(): array{
		$dorps = [];
		if($this->inventory !== null){
			$dorps = $this->inventory->getContents();
			$this->inventory->clearAll();
		}
		$dorps[] = ItemItem::get(ItemIds::MINECART, 0, 1);
		$dorps[] = ItemItem::get(BlockIds::CHEST, 0, 1);
		return $dorps;
	}

	public function onInteract(Player $player, ItemItem $item): void{
		if(!$player->isSpectator() or $player->isOp()){
		  $player->addWindow($this->getInventory());
		}
		parent::onInteract($player, $item);
	}

	protected function getSlotIndex($index){
		foreach($this->namedtag->Items as $i => $slot){
			if((int) $slot["Slot"] === (int) $index){
				return (int) $i;
			}
		}

		return -1;
	}

	public function getItem($index){
		$i = $this->getSlotIndex($index);
		if($i < 0){
			return ItemItem::get(ItemItem::AIR, 0, 0);
		}else{
			return ItemItem::nbtDeserialize($this->namedtag->Items[$i]);
		}
	}

	public function setItem($index, ItemItem $item){
		$i = $this->getSlotIndex($index);

		if($item->isNull()){
			if($i >= 0){
				unset($this->namedtag->Items[$i]);
			}
		}elseif($i < 0){
			for($i = 0; $i <= $this->getSize(); ++$i){
				if(!isset($this->namedtag->Items[$i])){
					break;
				}
			}
			$this->namedtag->Items[$i] = $item->nbtSerialize($index);
		}else{
			$this->namedtag->Items[$i] = $item->nbtSerialize($index);
		}

		return true;
	}


	/**
	 * @param Player $player
	 */
	public function spawnTo(Player $player): void{
		$pk = new AddEntityPacket();
		$pk->eid = $this->getId();
		$pk->type = self::NETWORK_ID;
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->speedX = 0;
		$pk->speedY = 0;
		$pk->speedZ = 0;
		$pk->yaw = 0;
		$pk->pitch = 0;
		$pk->metadata = $this->dataProperties;
		$player->dataPacket($pk);

		Entity::spawnTo($player);
	}
}
