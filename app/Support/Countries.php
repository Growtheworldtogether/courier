<?php

namespace App\Support;

class Countries
{
    /** ISO code => English name, United States first. */
    public static function all(): array
    {
        static $list;
        if ($list) {
            return $list;
        }

        $codes = ['US','AF','AL','DZ','AO','AR','AM','AU','AT','AZ','BS','BH','BD','BB','BY','BE','BZ','BJ','BO','BA','BW','BR','BG','BF','BI','KH','CM','CA','CV','CF','TD','CL','CN','CO','KM','CG','CD','CR','CI','HR','CU','CY','CZ','DK','DJ','DM','DO','EC','EG','SV','GQ','ER','EE','SZ','ET','FJ','FI','FR','GA','GM','GE','DE','GH','GR','GD','GT','GN','GW','GY','HT','HN','HK','HU','IS','IN','ID','IQ','IE','IL','IT','JM','JP','JO','KZ','KE','KW','KG','LA','LV','LB','LS','LR','LY','LT','LU','MG','MW','MY','MV','ML','MT','MR','MU','MX','MD','MN','ME','MA','MZ','MM','NA','NP','NL','NZ','NI','NE','NG','MK','NO','OM','PK','PA','PG','PY','PE','PH','PL','PT','PR','QA','RO','RW','KN','LC','VC','WS','SA','SN','RS','SC','SL','SG','SK','SI','SO','ZA','KR','SS','ES','LK','SD','SR','SE','CH','TW','TJ','TZ','TH','TG','TT','TN','TR','TM','UG','UA','AE','GB','UY','UZ','VE','VN','YE','ZM','ZW'];

        $list = [];
        foreach ($codes as $c) {
            $list[$c] = RoutePlanner::countryName($c);
        }
        $us = ['US' => $list['US']];
        unset($list['US']);
        asort($list);

        return $list = $us + $list;
    }
}
