<?php
// p = manage permissions, s = set web passwords
$perm_p=has_perm('p');
$perm_s=has_perm('s');
if (!$perm_p && !$perm_s) {
    error_notperm();
}

$w=input_array('w',array('','pass','perm'));

$smarty->assign('menu','perms');

// --- PERMISSION EDITOR ---
if ($w=='perm') {
    if (!$perm_p) {
	error_notperm();
    }
    $w2=input_array('w2',array('','add_perm','del_perm'));

    // resolve the target user
    if ($w2=='del_perm') {
	// the target user is taken from the permission row itself
	csrf_verify();
	$perm_id=input_num('perm_id');
	$del=db_fquery(sprintf(
	    'SELECT perm,nick FROM perm WHERE id=%d',
	    $perm_id
	));
	if (!$del) {
	    show_error('Právo nenalezeno!');
	}
	$idn=(int)$del['nick'];
    } else {
	$idn=input_num_0('idn');
	if ($idn==0) {
	    $fa=db_fquery(sprintf(
		'SELECT id FROM nicks WHERE LOWER(nick)=LOWER("%s")',
		input_string('nick')
	    ));
	    $idn=(int)($fa[0] ?? 0);
	}
    }
    $fa=db_fquery(sprintf(
	'SELECT nick FROM nicks WHERE id=%d',
	$idn
    ));
    if (!$fa) {
	show_error('Uživatel nenalezen!');
    }
    $nick=$fa[0];
    $smarty->assign('nick',$nick);
    $smarty->assign('idn',$idn);

    if ($idn == $auth->id) {
	show_error('Nemůžete editovat práva sám sobě');
    }

    if ($w2=='add_perm') {
	csrf_verify();
	$perm=input_char('perm');

	if (!has_perm($perm)) {
	    smarty_message('Nemůžete přidělit právo, které sám nemáte', 'error');
	} else {
	    // prevent duplicate permissions
	    $fa=db_fquery(sprintf(
		'SELECT id FROM perm WHERE perm="%s" AND nick=%d',
		$perm,$idn
	    ));
	    if (empty($fa[0])) {
		db_query(sprintf(
		    'INSERT INTO perm (perm,nick) VALUES ("%s",%d)',
		    $perm,$idn
		));
		smarty_message('Právo přidáno');
	    } else {
		smarty_message('Uživatel již toto právo má', 'error');
	    }
	}
    }
    if ($w2=='del_perm') {
	if (!has_perm($del['perm'])) {
	    smarty_message('Nemůžete odebrat úroveň práva, kterou sám nemáte', 'error');
	} else {
	    db_query(sprintf(
		'DELETE FROM perm WHERE id=%d LIMIT 1',
		$perm_id
	    ));
	    smarty_message('Právo odebráno');
	}
    }

    // target user's permissions; only those I have can be removed
    $q=db_query(sprintf(
	'SELECT perm.id,perm.perm AS letter,pn.name FROM perm LEFT JOIN perm_names pn ON pn.perm=perm.perm WHERE perm.nick=%d ORDER BY letter',
	$idn
    ));
    $perms=sql2smarty($q,array('id','letter','name'));
    foreach ($perms as $p) {
	$p->can_del=has_perm($p->letter);
    }
    $smarty->assign('perms',$perms);

    // only permissions I have myself can be granted
    $q=db_query('SELECT perm,name FROM perm_names ORDER BY name');
    $perm_list=array_values(array_filter(
	sql2smarty($q,array('perm','name')),
	fn($p) => has_perm($p->perm)
    ));
    $smarty->assign('perm_list',$perm_list);

    $smarty->assign('main','perms_editor');
    $smarty->assign('title','Práva - editace');
    return;
}

// --- WEB PASSWORD SETTINGS ---
if ($w=='pass') {
    if (!$perm_s) {
	error_notperm();
    }
    csrf_verify();
    $nick=input_string('nick');
    // raw on purpose: the password is only hashed, never interpolated into SQL
    $pass=(string)($_POST['pass'] ?? '');
    if ($pass==='') {
	smarty_message('Heslo nesmí být prázdné', 'error');
    } else {
	$passH = password_hash($pass, PASSWORD_ARGON2ID);
	db_query(sprintf(
	    'UPDATE nicks SET pass2="%s" WHERE LOWER(nick)=LOWER("%s")',
	    db_escape_string($passH), $nick
	));
	// the hash is salted, so an existing nick always counts as affected
	if (db_affected_rows()>=1) {
	    smarty_message('Heslo nastaveno');
	} else {
	    smarty_message('Uživatel nenalezen', 'error');
	}
    }
}

$smarty->assign('main','perms');
$smarty->assign('title','Práva');

if (!$perm_p) {
    return;
}

// --- PERMISSIONS TABLE ---
$q=db_query(
    'SELECT perm FROM perm_names ORDER BY perm'
);
$perms_list=sql2smarty($q,array('perm'));

$q=db_query(
    'SELECT perm.perm,n.nick FROM perm LEFT JOIN nicks n ON n.id=perm.nick ORDER BY nick'
);
$perms=sql2smarty($q,array('nick','perm'));
$perms_mat=array();

// Populate empty table
foreach ($perms as $k=>$v) {
    $perms_mat[$v->nick]=array();
    foreach ($perms_list as $k2=>$v2) {
	$perms_mat[$v->nick][$v2->perm]=false;
    }   
}

// Enable permissions that users have
foreach ($perms as $k=>$v) {
    $perms_mat[$v->nick][$v->perm]=$v->perm;
}

// Convert to numerically indexed array
$out=array();
$pos=0;
foreach ($perms_mat as $k=>$v) {
    $out[$pos]=array();
    if ($k != $auth->uname) {
	$out[$pos][0]='<a href="?w=perm&amp;nick='.rawurlencode($k).'">'.HE($k).'</a>';
    } else {
	$out[$pos][0]=HE($k);
    }
    $pos2=1;
    foreach ($perms_mat[$k] as $k2=>$v2) {
	$out[$pos][$pos2]=$perms_mat[$k][$k2];
	$pos2++;
    }
    $pos++;
}

$smarty->assign('perms_count',count($perms_list));
$smarty->assign('perms',$out);

$q=db_query(
    'SELECT perm AS level ,name FROM perm_names ORDER BY level'
);
$smarty->assign('perms_types',sql2smarty($q,array('level','name')));
