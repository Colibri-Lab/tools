<?php

namespace App\Modules\Tools\Models\Fields\Themes;

/**
 * Enum type values
 * @enum
 */
enum VarsTypeEnum:string 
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
			"color",
			"font-family",
			"size",
			"image",
			"border",
			"shadow",
			"value"
            # endregion Values;
        ]
    ];

    # region Properties:
	/** 
	 * @ru: Цвет
	 * @en: Colour
	 * @hy: Գույն
	 * @it: Colore
	 * @es: Color
	 * @kk: Түс
	 * @uz: Rang
	 * @const string
	 */
	case Color = 'color';
	/** 
	 * @ru: Название шрифта
	 * @en: Font name
	 * @hy: Տառատեսակի անվանումը
	 * @it: Nome del carattere
	 * @es: Nombre de la fuente
	 * @kk: Қаріп атауы
	 * @uz: Shrifting nomi
	 * @const string
	 */
	case FontFamily = 'font-family';
	/** 
	 * @ru: Размер
	 * @en: Size
	 * @hy: Չափ
	 * @it: Dimensione
	 * @es: Tamaño
	 * @kk: Өлшем
	 * @uz: O'lcham
	 * @const string
	 */
	case Size = 'size';
	/** 
	 * @ru: Изoбражение
	 * @en: Image
	 * @hy: Նկար
	 * @it: Immagine
	 * @es: Imagen
	 * @kk: Сурет
	 * @uz: Rasm
	 * @const string
	 */
	case Image = 'image';
	/** 
	 * @ru: Рамка
	 * @en: Frame
	 * @hy: Շրջանակ
	 * @it: Cornice
	 * @es: Marco
	 * @kk: Жиек
	 * @uz: Qo'rg'i
	 * @const string
	 */
	case Border = 'border';
	/** 
	 * @ru: Тень
	 * @en: Shadow
	 * @hy: Ստվեր
	 * @it: Ombra
	 * @es: Sombra
	 * @kk: Көлеңке
	 * @uz: Kuch
	 * @const string
	 */
	case Shadow = 'shadow';
	/** 
	 * @ru: Значение
	 * @en: Value
	 * @hy: Առժեք
	 * @it: Valore
	 * @es: Valor
	 * @kk: Мағына
	 * @uz: Qiymat
	 * @const string
	 */
	case Value = 'value';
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