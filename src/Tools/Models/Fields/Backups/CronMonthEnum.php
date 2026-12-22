<?php

namespace App\Modules\Tools\Models\Fields\Backups;

/**
 * Enum month values
 * @enum
 */
enum CronMonthEnum:string 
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
			"*",
			"00",
			"01",
			"02",
			"03",
			"04",
			"05",
			"06",
			"07",
			"08",
			"09",
			"10",
			"11",
			"12"
			 # endregion Values;
        ]
    ];

    # region Properties:
	/** 
	 * *
	 * @const string
	 */
	case Case1 = '*';
	/** 
	 * 00
	 * @const string
	 */
	case Value00 = '00';
	/** 
	 * 01
	 * @const string
	 */
	case Value01 = '01';
	/** 
	 * 02
	 * @const string
	 */
	case Value02 = '02';
	/** 
	 * 03
	 * @const string
	 */
	case Value03 = '03';
	/** 
	 * 04
	 * @const string
	 */
	case Value04 = '04';
	/** 
	 * 05
	 * @const string
	 */
	case Value05 = '05';
	/** 
	 * 06
	 * @const string
	 */
	case Value06 = '06';
	/** 
	 * 07
	 * @const string
	 */
	case Value07 = '07';
	/** 
	 * 08
	 * @const string
	 */
	case Value08 = '08';
	/** 
	 * 09
	 * @const string
	 */
	case Value09 = '09';
	/** 
	 * 10
	 * @const string
	 */
	case Value10 = '10';
	/** 
	 * 11
	 * @const string
	 */
	case Value11 = '11';
	/** 
	 * 12
	 * @const string
	 */
	case Value12 = '12';	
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