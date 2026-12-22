<?php

namespace App\Modules\Tools\Models\Fields\Backups;

/**
 * Enum dayofweek values
 * @enum
 */
enum CronDayofweekEnum:string 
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
			"0",
			"1",
			"2",
			"3",
			"4",
			"5",
			"6"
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
	 * @ru: Воскресенье
	 * @en: Sunday
	 * @hy: Կիրակի
	 * @it: Domenica
	 * @es: Domingo
	 * @kk: Жексенбі
	 * @uz: Yakshanba
	 * @const string
	 */
	case Value0 = '0';
	/** 
	 * @ru: Понедельник
	 * @en: Monday
	 * @hy: Երկուշաբթի
	 * @it: Lunedì
	 * @es: Lunes
	 * @kk: Дүйсенбі
	 * @uz: Dushanba
	 * @const string
	 */
	case Value1 = '1';
	/** 
	 * @ru: Вторник
	 * @en: Tuesday
	 * @hy: Երեքշաբթի
	 * @it: Martedì
	 * @es: Martes
	 * @kk: Сейсенбі
	 * @uz: Seshanba
	 * @const string
	 */
	case Value2 = '2';
	/** 
	 * @ru: Среда
	 * @en: Wednesday
	 * @hy: Չորեքշաբթի
	 * @it: Mercoledì
	 * @es: Miércoles
	 * @kk: Сәрсенбі
	 * @uz: Chorshanba
	 * @const string
	 */
	case Value3 = '3';
	/** 
	 * @ru: Четверг
	 * @en: Thursday
	 * @hy: Հինգշաբթի
	 * @it: Giovedì
	 * @es: Jueves
	 * @kk: Бейсенбі
	 * @uz: Payshanba
	 * @const string
	 */
	case Value4 = '4';
	/** 
	 * @ru: Пятница
	 * @en: Friday
	 * @hy: Ուրբաթ
	 * @it: Venerdì
	 * @es: Viernes
	 * @kk: Жұма
	 * @uz: Juma
	 * @const string
	 */
	case Value5 = '5';
	/** 
	 * @ru: Суббота
	 * @en: Saturday
	 * @hy: Շաբաթ
	 * @it: Sabato
	 * @es: Sábado
	 * @kk: Сенбі
	 * @uz: Shanba
	 * @const string
	 */
	case Value6 = '6';	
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