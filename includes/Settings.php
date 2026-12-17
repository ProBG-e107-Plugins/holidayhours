<?php
namespace ProBG\HolidayHours;

final class Settings
{
    const DEFAULTS = [
        'enabled'=>0, 'frequency'=>'session', 'frequency_hours'=>24,
        'reopen_on_revision'=>1, 'dismissal_per_language'=>1, 'delay_seconds'=>1,
        'missing_translation'=>'strict', 'modal_width'=>640,
        'modal_background'=>'#ffffff','modal_text'=>'#1f2937',
        'button_background'=>'#1d4ed8','button_text'=>'#ffffff',
    ];

    private static function value($key,$value)
    {
        if (in_array($key,['enabled','reopen_on_revision','dismissal_per_language'],true)) {
            return in_array($value,[0,1,'0','1',false,true],true)?(int)$value:null;
        }
        if ($key==='frequency') { return in_array($value,['always','session','day','week','custom','notice'],true)?$value:null; }
        if ($key==='missing_translation') { return in_array($value,['strict','default','english'],true)?$value:null; }
        $limits=['frequency_hours'=>[1,8760],'delay_seconds'=>[0,60],'modal_width'=>[320,960]];
        if (isset($limits[$key])) {
            if (!is_int($value) && (!is_string($value)||!preg_match('/^[0-9]{1,5}$/D',$value))) { return null; }
            $n=(int)$value;
            return $n>=$limits[$key][0]&&$n<=$limits[$key][1]?$n:null;
        }
        return is_string($value)&&preg_match('/^#[0-9a-f]{6}$/iD',$value)?strtolower($value):null;
    }

    private static function luminance($hex)
    {
        $channels=[];
        foreach ([1,3,5] as $i) {
            $v=hexdec(substr($hex,$i,2))/255;
            $channels[]=$v<=0.04045?$v/12.92:pow(($v+0.055)/1.055,2.4);
        }
        return $channels[0]*0.2126+$channels[1]*0.7152+$channels[2]*0.0722;
    }

    private static function contrast($a,$b)
    {
        $x=self::luminance($a); $y=self::luminance($b);
        return (max($x,$y)+0.05)/(min($x,$y)+0.05);
    }

    /** Untrusted or legacy preferences fall back to safe defaults. */
    public static function read(array $raw)
    {
        $out=self::DEFAULTS;
        foreach ($out as $key=>$default) {
            if (isset($raw[$key])) {
                $v=self::value($key,$raw[$key]);
                if ($v!==null) { $out[$key]=$v; }
            }
        }
        foreach ([['modal_background','modal_text'],['button_background','button_text']] as $pair) {
            if (self::contrast($out[$pair[0]],$out[$pair[1]])<4.5) {
                foreach ($pair as $key) { $out[$key]=self::DEFAULTS[$key]; }
            }
        }
        return $out;
    }

    public static function validate(array $raw)
    {
        $out=[];
        foreach (self::DEFAULTS as $key=>$default) {
            $v=isset($raw[$key])?self::value($key,$raw[$key]):null;
            if ($v===null) { throw new \InvalidArgumentException('Invalid preference'); }
            $out[$key]=$v;
        }
        foreach ([['modal_background','modal_text'],['button_background','button_text']] as $pair) {
            if (self::contrast($out[$pair[0]],$out[$pair[1]])<4.5) { throw new \InvalidArgumentException('Insufficient color contrast'); }
        }
        return $out;
    }
}
