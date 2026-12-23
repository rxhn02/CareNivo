<?php
echo '<details><summary>Edit test</summary>';
form('edit_test',['id'=>$t['id']]);
field('name','Test name','text',$t['test_name']);
field('sample','Sample type','text',$t['sample']);
endform('Update test');echo '</details>';
foreach($m->all('SELECT * FROM test_parameters WHERE test_id=?',$t['id']) as $param){
    echo '<p>'.e($param['parameter_name'].' · '.$param['sex'].' · ages '.$param['min_age'].'–'.$param['max_age'].' · '.$param['normal_from'].' to '.$param['normal_to'].' '.$param['unit'].' · critical below '.($param['critical_below']??'—').' or above '.($param['critical_above']??'—')).'</p>';
    button('remove_parameter','Remove parameter',['id'=>$param['id']]);
}
echo '<details><summary>Add parameter</summary><p>Use fictional values for class. Saving the same name, sex and age interval updates that rule. More specific matches take precedence.</p>';
form('parameter',['id'=>$t['id']]);
field('label','Parameter name');field('unit','Unit','text','','');
selectBox('sex','Applies to',statusList(['all','male','female','other']));
field('min_age','Minimum age','number',0);field('max_age','Maximum age','number',150);
foreach(['normal_from','normal_to','critical_below','critical_above'] as $k)
    field($k,ucfirst(str_replace('_',' ',$k)),'number','',(str_starts_with($k,'normal')?'required ':'').'step="0.001"');
endform('Save parameter');echo '</details>';
