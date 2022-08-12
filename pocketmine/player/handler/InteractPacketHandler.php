<?php

namespace pocketmine\player\handler;

use pocketmine\entity\animal\walking\Horse;
use pocketmine\entity\animal\walking\Sheep;
use pocketmine\entity\animal\walking\Cow;
use pocketmine\entity\Entity;
use pocketmine\entity\monster\walking\Creeper;
use pocketmine\Player;
use pocketmine\item\Item;
use pocketmine\event\entity\EntityRideEvent;
use pocketmine\event\TextContainer;
use pocketmine\network\mcpe\protocol\DataPacket;
use pocketmine\network\mcpe\protocol\InteractPacket;
use pocketmine\level\sound\MilkSound;

class InteractPacketHandler extends PacketHandler{

	/**
	 * @param InteractPacket $packet
	 *
	 * @return bool
	 */
	public function handle(DataPacket $packet): bool{
		switch($packet->action){
			case InteractPacket::ACTION_RIGHT_CLICK:
				return $this->handleRightClick($packet);
			case InteractPacket::ACTION_OPEN_INVENTORY:
				return $this->handleOpenInventory($packet);
			case InteractPacket::ACTION_MOUSEOVER:
				return $this->handleMouseOver($packet);
			case InteractPacket::ACTION_LEAVE_VEHICLE:
				return $this->handleLeaveVehicle($packet);
		}

		return false;
	}

	private function handleRightClick(InteractPacket $packet): bool{
		$target = $this->player->getLevel()->getEntity($packet->target);
		if($target instanceof Horse){
			$isSneaking = $this->player->isSneaking();
			if($target->canEat($this->player->getItemInHand())){
				$target->eat($this->player->getItemInHand());
			}elseif($isSneaking && $target->isTamed()){
				$this->player->addWindow($target->getInventory());
			}elseif(!$isSneaking){
				$this->player->getServer()->getPluginManager()->callEvent($event = new EntityRideEvent($target, $this->player));
				if(!$event->isCancelled()){
					$target->mount($this->player);
				}
			}

			return true;
		}

		if($target instanceof Creeper and $this->player->getInventory()->getItemInHand()->getId() === 259 and !$this->player->isSneaking()){
			if(!$target->startExplosion){
				$item = $this->player->getInventory()->getItemInHand();
				$target->startExplosion = true;
				if($item->getDamage() >= 65){
					$this->player->getInventory()->setItemInHand(Item::get(0, 0, 0));
				}else{
					$item->setDamage($item->getDamage() + 1);
					$this->player->getInventory()->setItemInHand($item);
				}
				return true;
			}
		}

		if(($item = $this->player->getInventory()->getItemInHand())->getId() == 421 and !$target instanceof Player and $item->hasCustomName()){
			$item->setCount($item->getCount() - 1);
			$this->player->getInventory()->setItemInHand($item);
			$target->setNameTag($item->getCustomName());
			$target->setNameTagVisible();
			return true;
		}

		if($target instanceof Cow and $this->player->getInventory()->getItemInHand()->getId() == 325 and $this->player->getInventory()->getItemInHand()->getDamage() == 0){
			$item = $this->player->getInventory()->getItemInHand();
			$item->setCount($item->getCount() - 1);
			$this->player->getInventory()->setItemInHand($item);
			$this->player->getInventory()->addItem(Item::get(325, 1, 1));
			$this->getLevel()->addSound(new MilkSound($target));
			return true;
		}

		if($target instanceof Sheep and $this->player->getInventory()->getItemInHand()->getId() == 359){
			if($target->shear()){
				$item = $this->player->getInventory()->getItemInHand();
				if($item->getDamage() >= 238){
					$this->player->getInventory()->setItemInHand(Item::get(0, 0, 0));
				}else{
					$item->setDamage($item->getDamage() + 1);
					$this->player->getInventory()->setItemInHand($item);
				}
			}
			return true;
		}

		return false;
	}

	private function handleOpenInventory(InteractPacket $packet): bool{
		$target = $this->player->getLevel()->getEntity($packet->target);
		if($target instanceof Horse){
			$this->player->addWindow($target->getInventory());
			return true;
		}
		return false;
	}

	private function handleMouseOver(InteractPacket $packet): bool{
		$target = $this->player->getLevel()->getEntity($packet->target);

		//Лошадь
		if($target instanceof Horse && $target->distance($this->player) <= 4){
			$isSneaking = $this->player->isSneaking();
			if($target->canEat($this->player->getItemInHand())){
				$this->player->setInteractiveTag(new TextContainer("action.interact.feed"));
			}elseif($isSneaking && $target->isTamed()){
				$this->player->setInteractiveTag(new TextContainer("action.interact.opencontainer"));
			}elseif(!$isSneaking){
				$this->player->setInteractiveTag(new TextContainer("action.interact.ride.horse"));
			}else{
				$this->player->removeInteractiveTag();
			}
		}
		//Поджиг крипера
		elseif($target instanceof Creeper && $target->distance($this->player) <= 4){
			if(!$this->player->isSneaking() and $this->player->getInventory()->getItemInHand()->getId() == 259){
				$this->player->setInteractiveTag(new TextContainer("action.interact.creeper"));
			}else{
				$this->player->removeInteractiveTag();
			}
		}
		//назвать биркой
		elseif(($item = $this->player->getInventory()->getItemInHand()->getId()) == 421 and !$target instanceof Player and $target instanceof Entity and $target->distance($this->player) <= 4 and $item->hasCustomName()){
			$this->player->setInteractiveTag(new TextContainer("Назвать"));
		}
		//подоить корову)
		elseif($target instanceof Cow and $this->player->getInventory()->getItemInHand()->getId() == 325 and $this->player->getInventory()->getItemInHand()->getDamage() == 0 and $target->distance($this->player) <= 4){
			$this->player->setInteractiveTag(new TextContainer("action.interact.milk"));
		}
		//подстричь овчу
		elseif($target instanceof Sheep and $this->player->getInventory()->getItemInHand()->getId() == 359 and $target->distance($this->player) <= 4){
			$this->player->setInteractiveTag(new TextContainer("action.interact.shear"));
			//Удаляет таг
		}else{
			$this->player->removeInteractiveTag();
		}

		return true;
	}

	private function handleLeaveVehicle(InteractPacket $packet): bool{
		$target = $this->player->getLevel()->getEntity($packet->target);
		if($target instanceof Horse){
			$target->dismount($this->player);
			return true;
		}
		return false;
	}

}
