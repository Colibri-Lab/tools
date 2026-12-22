<?php

namespace App\Modules\Tools\Models\Fields\Backups;

/**
 * Enum status values
 * @enum
 */
enum StatusEnum:string 
{
    /**
     * Json schema for the model properties
     * @public
     * @const
     * @var array
     */
    public const JsonSchema = [
        'type' => 'string',
        'enum' => [
            # region Values:
			"paused",
			"started"
			 # endregion Values;
        ]
    ];

    # region Properties:
	/** 
	 * @ru: Остановлено
	 * @en: Stopped
	 * @hy: Դադարեցված է
	 * @it: Fermato
	 * @es: Detenido
	 * @kk: Тоқтатылған
	 * @uz: To'xtatilgan
	 * @const string
	 */
	case Paused = 'paused';
	/** 
	 * @ru: Включено
	 * @en: Enabled
	 * @hy: Ներառված
	 * @it: Abilitato
	 * @es: Habilitado
	 * @kk: Қосылған
	 * @uz: Yoqilgan
	 * @const string
	 */
	case Started = 'started';	
	# endregion Properties;
    
    /**
     * Returns string representation of value
     * @returns string
     * @public
     */
	public function ToString(): string {
        return (string)$this->value;
    }
}