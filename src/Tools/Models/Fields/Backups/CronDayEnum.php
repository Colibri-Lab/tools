<?php

namespace App\Modules\Tools\Models\Fields\Backups;

/**
 * Enum day values
 * @enum
 */
enum CronDayEnum:string 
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
			"12",
			"13",
			"14",
			"15",
			"16",
			"17",
			"18",
			"19",
			"20",
			"21",
			"22",
			"23",
			"24",
			"25",
			"26",
			"27",
			"28",
			"29",
			"30",
			"31"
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
	/** 
	 * 13
	 * @const string
	 */
	case Value13 = '13';
	/** 
	 * 14
	 * @const string
	 */
	case Value14 = '14';
	/** 
	 * 15
	 * @const string
	 */
	case Value15 = '15';
	/** 
	 * 16
	 * @const string
	 */
	case Value16 = '16';
	/** 
	 * 17
	 * @const string
	 */
	case Value17 = '17';
	/** 
	 * 18
	 * @const string
	 */
	case Value18 = '18';
	/** 
	 * 19
	 * @const string
	 */
	case Value19 = '19';
	/** 
	 * 20
	 * @const string
	 */
	case Value20 = '20';
	/** 
	 * 21
	 * @const string
	 */
	case Value21 = '21';
	/** 
	 * 22
	 * @const string
	 */
	case Value22 = '22';
	/** 
	 * 23
	 * @const string
	 */
	case Value23 = '23';
	/** 
	 * 24
	 * @const string
	 */
	case Value24 = '24';
	/** 
	 * 25
	 * @const string
	 */
	case Value25 = '25';
	/** 
	 * 26
	 * @const string
	 */
	case Value26 = '26';
	/** 
	 * 27
	 * @const string
	 */
	case Value27 = '27';
	/** 
	 * 28
	 * @const string
	 */
	case Value28 = '28';
	/** 
	 * 29
	 * @const string
	 */
	case Value29 = '29';
	/** 
	 * 30
	 * @const string
	 */
	case Value30 = '30';
	/** 
	 * 31
	 * @const string
	 */
	case Value31 = '31';	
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