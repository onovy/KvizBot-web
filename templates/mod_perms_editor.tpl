<h2>{$title|escape}</h2>

{include file="../onovyPHPlib/templates/message.tpl"}

<p>
<strong>{$nick|escape}</strong>
</p>

<h3>Aktuální práva</h3>
<table class='table'>
<tr>
    <th>L</th>
    <th>Název</th>
    <th></th>
</tr>
{section name=sec1 loop=$perms}
<tr>
    <td>{$perms[sec1]->letter}</td>
    <td>{$perms[sec1]->name|escape}</td>
    <td>
{if $perms[sec1]->can_del}
	<form method='post' action='perms.htm' onsubmit="return confirm('Opravdu odebrat?');">
	<input type='hidden' name='w' value='perm' />
	<input type='hidden' name='w2' value='del_perm' />
	<input type='hidden' name='perm_id' value='{$perms[sec1]->id}' />
	<input type='submit' value='Odebrat' />
	</form>
{/if}
    </td>
</tr>
{/section}
</table>

<h3>Přidání práva</h3>
<form method='post' action='perms.htm'>
<input type='hidden' name='w' value='perm' />
<input type='hidden' name='w2' value='add_perm' />
<input type='hidden' name='idn' value='{$idn}' />
<table class='form'>
<tr>
    <th>Právo:</th>
    <td>
	<select name='perm'>
{section name=sec1 loop=$perm_list}
	    <option value='{$perm_list[sec1]->perm}'>{$perm_list[sec1]->name|escape}</option>
{/section}
	</select>
    </td>
</tr><tr>
    <td></td>
    <td><input type='submit' value='Přidat' /></td>
</tr>
</table>
</form>
