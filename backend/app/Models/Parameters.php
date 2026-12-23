<?php
// Select the applicable ranges using the age at sample collection.
// All limits come from the local test catalog. There are no built-in clinical limits.
function rangesFor($m,$request){
    $rows=$m->all("SELECT t.* FROM lab_requests l JOIN patients p ON p.id=l.patient_id
        JOIN test_parameters t ON t.test_id=l.test_id
        JOIN lab_reports r ON r.request_id=l.id AND r.version=(SELECT MAX(version) FROM lab_reports WHERE request_id=l.id)
        WHERE l.id=? AND (t.sex='all' OR t.sex=p.gender)
        AND TIMESTAMPDIFF(YEAR,p.date_of_birth,r.taken_at) BETWEEN t.min_age AND t.max_age
        ORDER BY (t.sex='all') ASC,(t.max_age-t.min_age) ASC,t.id DESC",$request);
    $out=[];
    foreach($rows as $row)$out[mb_strtolower($row['parameter_name'])]??=$row;
    return array_values($out);
}
function resultFlag($range,$value){
    check(is_numeric($value)&&is_finite((float)$value),'Enter a numeric result for '.$range['parameter_name'].'.');
    if(($range['critical_below']!==null && $value<$range['critical_below'])||
       ($range['critical_above']!==null && $value>$range['critical_above']))return 'critical';
    if($value<$range['normal_from'])return 'low';
    return $value>$range['normal_to']?'high':'normal';
}
