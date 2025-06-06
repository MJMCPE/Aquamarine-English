<?php

namespace pocketmine\inventory\entity;

use pocketmine\entity\passive\Horse;
use pocketmine\inventory\{BaseInventory, InventoryType};
use pocketmine\item\Item;
use pocketmine\network\mcpe\protocol\{LevelSoundEventPacket, UpdateEquipPacket};
use pocketmine\Player;

class HorseInventory extends BaseInventory
{

	private const EQUIP_DATA = "0a000905736c6f74730a04090d61636365707465644974656d730a020a08736c6f744974656d0105436f756e7401020644616d616765000002026964490100000a046974656d0105436f756e7401020644616d616765000002026964490100030a736c6f744e756d6265720000090d61636365707465644974656d730a080a08736c6f744974656d0105436f756e7401020644616d616765000002026964a00100000a08736c6f744974656d0105436f756e7401020644616d616765000002026964a10100000a08736c6f744974656d0105436f756e7401020644616d616765000002026964a20100000a08736c6f744974656d0105436f756e7401020644616d616765000002026964a30100000a046974656d0105436f756e7401020644616d616765000002026964a10100030a736c6f744e756d626572020000";
	private const WINDOW_TYPE = 12;

	public function __construct(Horse $holder, array $items = []){
		parent::__construct($holder, InventoryType::get(InventoryType::CHEST), $items);
	}

	public function onOpen(Player $who): void{
		parent::onOpen($who);

		$who->dataPacket(
			UpdateEquipPacket::create(
				$this->holder->getId(),
				$who->getWindowId($this),
				self::WINDOW_TYPE,
				hex2bin(self::EQUIP_DATA),
			)
		);

		$this->sendContents($who);
		if ($this->getItem(0)->getId() === Item::SADDLE) {
			$this->playSaddleSound();
		}
	}

	public function onSlotChange(int $index, Item $before, bool $send): void{
		parent::onSlotChange($index, $before, $send);

		if ($index == 0) {
			if ($this->getItem($index)->getId() == Item::SADDLE) {
				$this->holder->setSaddledDataFlags(true);

				$this->playSaddleSound();
			} else {
				$this->holder->setSaddledDataFlags(false);
			}
		} elseif ($index == 1) {
			$this->holder->syncChestPlate();

			if ($this->getItem($index)->getId() !== 0) {
				$this->playArmorSound();
			}
		}
	}

	private function playSaddleSound(){
		$this->holder->getLevel()->broadcastLevelSoundEvent(
			$this->holder,
			LevelSoundEventPacket::SOUND_SADDLE,
			2118423
		);
	}

	private function playArmorSound(){
		$this->holder->getLevel()->broadcastLevelSoundEvent(
			$this->holder,
			LevelSoundEventPacket::SOUND_ARMOR,
			2118423
		);
	}

	public function setChestPlate(Item $item){
		if ($item->getId() === Item::LEATHER_HORSE_ARMOR
			|| $item->getId() === Item::IRON_HORSE_ARMOR
			|| $item->getId() === Item::GOLD_HORSE_ARMOR
			|| $item->getId() === Item::DIAMOND_HORSE_ARMOR
			|| $item->getId() === Item::AIR) {
			$this->setItem(1, $item);
		}
	}

	public function getChestPlate(): Item{
		return $this->getItem(1);
	}

	public function setSaddled(bool $isSaddled){
		$this->setItem(0, $isSaddled ? Item::get(Item::SADDLE) : Item::get(Item::AIR));
	}
}
