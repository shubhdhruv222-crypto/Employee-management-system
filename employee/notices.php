<?php
require __DIR__.'/../includes/modules.php';$user=require_roles(['employee','hr']);$rows=query_rows('SELECT title,body,created_at FROM notices ORDER BY created_at DESC');page_start('Notices',$user);
?><section class="card"><h2>Company notices</h2><?php if(!$rows):?><p>There are no notices yet.</p><?php endif;foreach($rows as $n):?><article class="feedback-item"><h3><?=h($n['title'])?></h3><p class="feedback-meta"><?=h($n['created_at'])?></p><p><?=nl2br(h($n['body']))?></p></article><?php endforeach;?></section><?php page_end();
