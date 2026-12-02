<?php

namespace pocketmine\player\handler;

use pocketmine\entity\{Entity, Vehicle, MinecartTNT};
use pocketmine\entity\hostile\Creeper;
use pocketmine\entity\MinecartHopper;
use pocketmine\entity\passive\Horse;
use pocketmine\Player;
use pocketmine\item\Item;
use pocketmine\event\entity\EntityRideEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\TextContainer;
use pocketmine\network\mcpe\protocol\DataPacket;
use pocketmine\network\mcpe\protocol\InteractPacket;
use pocketmine\level\sound\MilkSound;
use pocketmine\entity\MinecartChest;
use pocketmine\entity\Minecart;
use pocketmine\entity\passive\Cow;
use pocketmine\entity\passive\Sheep;
use pocketmine\entity\passive\Villager;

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
		if($target instanceof Entity){
			$item = $this->player->getInventory()->getItemInHand();
			$this->player->getServer()->getPluginManager()->callEvent(($ev = new PlayerInteractEvent($this->player, $item, $target, 0, PlayerInteractEvent::PHYSICAL)));
			if(!$ev->isCancelled()){
				$target->onInteract($this->player, $this->player->getInventory()->getItemInHand());
				if($target->isClosed() or !$target->isAlive()){
					return true;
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
		if($target instanceof Villager){
			$target->openTrading($this->player);
			return true;
		}
		return false;
	}

	private function handleMouseOver(InteractPacket $packet): bool{
		$target = $this->player->getLevel()->getEntity($packet->target);
		$item = $this->player->getInventory()->getItemInHand();

		//Horse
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
		//Ignite creeper
		elseif($target instanceof Creeper && $target->distance($this->player) <= 4){
			if(!$this->player->isSneaking() and $item->getId() == 259){
				$this->player->setInteractiveTag(new TextContainer("action.interact.creeper"));
			}else{
				$this->player->removeInteractiveTag();
			}
		}
		elseif($target instanceof MinecartTNT && $target->distance($this->player) <= 4){
			if(!$this->player->isSneaking() and $item->getId() == 259){
				$this->player->setInteractiveTag(new TextContainer("action.interact.creeper"));
			}else{
				$this->player->removeInteractiveTag();
			}
		}
		elseif(($target instanceof MinecartChest or $target instanceof MinecartHopper) && $target->distance($this->player) <= 4){
			if(!$this->player->isSneaking()){
				$this->player->setInteractiveTag(new TextContainer("action.interact.opencontainer"));
			}else{
				$this->player->removeInteractiveTag();
			}
		}elseif($target instanceof Minecart && $target->distance($this->player) <= 4){
			if(!$this->player->isSneaking()){
				$this->player->setInteractiveTag(new TextContainer("action.interact.ride.minecart"));
			}else{
				$this->player->removeInteractiveTag();
			}
		}
		//Villager trading
		elseif($target instanceof Villager && $target->distance($this->player) <= 4){
			$this->player->setInteractiveTag(new TextContainer("action.interact.trade"));
		}
		//name with a tag
		elseif($item->getId() == 421 and !$target instanceof Player and $target instanceof Entity and $target->distance($this->player) <= 4 and $item->hasCustomName()){
			$this->player->setInteractiveTag(new TextContainer("action.interact.name"));
		}
		//milk a cow)
		elseif($target instanceof Cow and $item->getId() == 325 and $item->getDamage() == 0 and $target->distance($this->player) <= 4){
			$this->player->setInteractiveTag(new TextContainer("action.interact.milk"));
		}
		//shear a sheep
		elseif($target instanceof Sheep and $item->getId() == 359 and $target->distance($this->player) <= 4){
			$this->player->setInteractiveTag(new TextContainer("action.interact.shear"));
			//Removes the tag
		}else{
			$this->player->removeInteractiveTag();
		}

		return true;
	}

	private function handleLeaveVehicle(InteractPacket $packet): bool{
		$target = $this->player->getLevel()->getEntity($packet->target);
		if(($target instanceof Horse or $target instanceof Vehicle) and $target->getLinkedEntity() instanceof $this->player){
			$target->dismount($this->player);
			return true;
		}
		return false;
	}

}
