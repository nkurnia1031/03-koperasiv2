<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use app\HRD\Contracts\HrConflictException;
use app\HRD\Contracts\HrValidationException;

final class PayrollPolicyService
{
    public static function defaults(): array
    {
        return ['production_enabled'=>false,'finalization_enabled'=>false,
            'work_schedule'=>['daily_minutes'=>480,'weekly_days'=>5,'weeks_per_month'=>4,'monthly_minutes'=>9600],
            'hourly_payroll'=>['enabled'=>true,'base_divisor_hours'=>160],
            'payroll_cycle'=>['period'=>'previous_calendar_month','payment_day'=>25,'weekend_policy'=>'fixed_date'],
            'paid_time'=>['holiday_scope'=>'national','permission_status'=>'valid','trip_statuses'=>['approved','ongoing','awaiting_settlement','completed']],
            'overtime'=>['component_code'=>'overtime_rate','payment_lag_months'=>1,'rate_basis'=>'employee_hourly_component'],
            'bpjs'=>['enabled'=>false,'health_employee_rate'=>1.0,'health_employer_rate'=>4.0,'health_wage_cap'=>12000000,
                'jht_employee_rate'=>2.0,'jht_employer_rate'=>3.7,'jp_employee_rate'=>1.0,'jp_employer_rate'=>2.0,
                'jkk_employer_rate'=>0.54,'jkm_employer_rate'=>0.3],
            'pph21'=>['enabled'=>false,'method'=>'ter_monthly'],
            'shortage_deduction'=>['enabled'=>false,'target_minutes'=>10380,'hourly_divisor'=>173,'basis'=>'base_plus_fixed','rounding'=>'ceil'],
            'manual_deductions'=>[]];
    }

    public static function normalize(array $input): array
    {
        $config=self::defaults(); $bool=static fn($v):bool=>in_array($v,[true,1,'1','on','true'],true);
        $config['work_schedule']['daily_minutes']=(int)self::number($input['daily_work_minutes']??480,60,1440,'daily_work_minutes');
        $config['work_schedule']['weekly_days']=(int)self::number($input['weekly_work_days']??5,1,7,'weekly_work_days');
        $config['work_schedule']['weeks_per_month']=(int)self::number($input['weeks_per_month']??4,1,6,'weeks_per_month');
        $config['work_schedule']['monthly_minutes']=$config['work_schedule']['daily_minutes']*$config['work_schedule']['weekly_days']*$config['work_schedule']['weeks_per_month'];
        $config['hourly_payroll']['enabled']=true;
        $config['hourly_payroll']['base_divisor_hours']=160;
        $config['bpjs']['enabled']=$bool($input['bpjs_enabled']??false);
        foreach(['health_employee_rate','health_employer_rate','health_wage_cap','jht_employee_rate','jht_employer_rate','jp_employee_rate','jp_employer_rate','jkk_employer_rate','jkm_employer_rate'] as $key){$config['bpjs'][$key]=self::number($input[$key]??$config['bpjs'][$key],0,100,$key);}
        $config['pph21']['enabled']=$bool($input['pph21_enabled']??false); $config['pph21']['method']=in_array($input['pph21_method']??'ter_monthly',['ter_monthly','annual_article17'],true)?$input['pph21_method']:'ter_monthly';
        $config['shortage_deduction']['enabled']=$bool($input['shortage_enabled']??false); $config['shortage_deduction']['target_minutes']=(int)self::number($input['shortage_target_minutes']??10380,0,100000,'shortage_target_minutes'); $config['shortage_deduction']['hourly_divisor']=self::number($input['shortage_hourly_divisor']??173,1,744,'shortage_hourly_divisor');
        return $config;
    }

    public function save(array $input,string $effectiveFrom): array
    {
        if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$effectiveFrom)||!checkdate((int)substr($effectiveFrom,5,2),(int)substr($effectiveFrom,8,2),(int)substr($effectiveFrom,0,4))) throw new HrValidationException('Tanggal berlaku kebijakan tidak valid.');
        $config=self::normalize($input); $row=$this->first($this->connection->run('SELECT * FROM hr_payroll_policies WHERE effective_from<=? AND (effective_until IS NULL OR effective_until>=?) ORDER BY effective_from DESC,version DESC LIMIT 1',$effectiveFrom,$effectiveFrom));
        if($row && (string)$row->effective_from===$effectiveFrom) throw new HrConflictException('Sudah ada kebijakan pada tanggal berlaku tersebut.');
        $version=(int)($this->connection->run('SELECT COALESCE(MAX(version),0)+1 version FROM hr_payroll_policies')[0]->version??1);
        if($row){$until=(new \DateTimeImmutable($effectiveFrom))->modify('-1 day')->format('Y-m-d');$this->connection->update('hr_payroll_policies',['effective_until'=>$until],['id'=>(int)$row->id]);}
        $this->connection->insert('hr_payroll_policies',['code'=>'policy-'.$effectiveFrom,'version'=>$version,'effective_from'=>$effectiveFrom,'effective_until'=>null,'config'=>json_encode($config,JSON_UNESCAPED_UNICODE),'locked_at'=>null]);
        return ['id'=>(int)$this->connection->lastInsertId(),'version'=>$version,'effective_from'=>$effectiveFrom,'config'=>$config,'previous'=>$row?json_decode((string)$row->config,true):null];
    }

    private function number(mixed $value,float $min,float $max,string $field):float{$number=is_numeric($value)?(float)$value:-1;if($number<$min||$number>$max)throw new HrValidationException('Nilai '.$field.' berada di luar batas yang diizinkan.',[$field=>['Periksa nilai konfigurasi.']]);return $number;}
    private function first(mixed $rows):?object{$row=is_array($rows)?($rows[0]??null):null;return is_object($row)?$row:(is_array($row)?(object)$row:null);}
    public function __construct(private readonly object $connection){}
}
