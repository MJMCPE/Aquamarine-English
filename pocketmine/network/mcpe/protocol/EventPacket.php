<?php

/*
 *
 *                            __  __ _
 *     /\                    |  \/  (_)
 *    /  \   __ _ _   _  __ _| \  / |_ _ __   ___
 *   / /\ \ / _` | | | |/ _` | |\/| | | '_ \ / _ \
 *  / ____ \ (_| | |_| | (_| | |  | | | | | |  __/
 * /_/    \_\__, |\__,_|\__,_|_|  |_|_|_| |_|\___|
 *             | |
 *             |_|
 *
 * This program is private software. No license required.
 * Publication of this program is forbidden and will be punished.
 *
 * @author GreenWix Project
 * @link https://www.greenwix.fun
 *
 *
*/

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

#include <rules/DataPacket.h>

class EventPacket extends DataPacket{
	public const int NETWORK_ID = ProtocolInfo::EVENT_PACKET;

 const TYPE_ACHIEVEMENT_AWARDED = 0;
 const TYPE_ENTITY_INTERACT = 1;
 const TYPE_PORTAL_BUILT = 2;
 const TYPE_PORTAL_USED = 3;
 const TYPE_MOB_KILLED = 4;
 const TYPE_CAULDRON_USED = 5;
 const TYPE_PLAYER_DEATH = 6;
 const TYPE_BOSS_KILLED = 7;
 const TYPE_AGENT_COMMAND = 8;
 const TYPE_AGENT_CREATED = 9;

	public $eid;
	public $eventData;
	public $type;

	public function decode(): void{
		$this->eid = $this->getEntityRuntimeId();
		$this->eventData = $this->getVarInt();
		$this->type = $this->getByte();

		//TODO: nice confusing mess
	}

	public function encode(): void{
		$this->putEntityRuntimeId($this->eid);
		$this->putVarInt($this->eventData);
		$this->putByte($this->type);

		//TODO: also nice confusing mess
	}

	public function mustBeDecoded() : bool{
		return false;
	}

	public function getName(): string{
		return "EventPacket";
	}
}
