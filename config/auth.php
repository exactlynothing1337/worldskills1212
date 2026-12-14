<?php
return ['defaults'=>['guard'=>'web'],'guards'=>['web'=>['driver'=>'session','provider'=>'organizers']],
'providers'=>['organizers'=>['driver'=>'eloquent','model'=>App\Models\Organizer::class]]];
