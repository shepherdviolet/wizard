<?php
/**
 * 内部格式转换适配类（替代已停止维护的 soapbox/laravel-formatter，API 保持一致）。
 *
 * 仅实现本项目实际使用的 JSON / YAML / array 转换，输出与原实现逐字节一致：
 * - toJson(): json_encode($this->toArray())
 * - toYaml(): Spyc::YAMLDump($this->toArray())
 *
 * @see https://github.com/SoapBox/laravel-formatter
 */

namespace App\Components;

use InvalidArgumentException;
use Spyc;

class Formatter
{
    /**
     * Add class constants that help define input format
     */
    const CSV  = 'csv';
    const JSON = 'json';
    const XML  = 'xml';
    const ARR  = 'array';
    const YAML = 'yaml';

    private static $supportedTypes = [self::CSV, self::JSON, self::XML, self::ARR, self::YAML];

    /**
     * @var array|null
     */
    private $array;

    /**
     * Make: Returns an instance of formatter initialized with data and type
     *
     * @param  mixed       $data      The data that formatter should parse
     * @param  string      $type      The type of data formatter is expected to parse
     * @param  string      $delimiter The delimitation of data formatter to csv
     * @return Formatter
     */
    public static function make($data, $type, $delimiter = null)
    {
        if (!in_array($type, self::$supportedTypes)) {
            throw new InvalidArgumentException(
                'make function only accepts [csv, json, xml, array] for $type but ' . $type . ' was provided.'
            );
        }

        $formatter = new self();

        switch ($type) {
            case self::JSON:
                $formatter->array = json_decode(trim($data), true);
                break;
            case self::YAML:
                if (!is_string($data)) {
                    throw new InvalidArgumentException(
                        'YamlParser only accepts (string) [yaml] for $data.'
                    );
                }
                $formatter->array = Spyc::YAMLLoadString($data);
                break;
            default:
                $formatter->array = $data;
        }

        return $formatter;
    }

    public function toJson()
    {
        return json_encode($this->array);
    }

    public function toArray()
    {
        return $this->array;
    }

    public function toYaml()
    {
        return Spyc::YAMLDump($this->array);
    }
}
