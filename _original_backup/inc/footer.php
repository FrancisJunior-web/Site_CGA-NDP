<?php
$base = $base ?? '';
$reseaux = array_filter((array)site('reseaux'), function ($u) { return $u && preg_match('#^https?://#i', (string)$u); });
$fl = (array)site('flottant'); $wa = preg_replace('/[^0-9]/', '', (string)site('whatsapp'));
?>
<footer class="pied"><div class="wrap">
  <div class="pied-in">
    <div><div class="marque"><?= h(site('marque')) ?></div>
      <p><?= h(site('pied_presentation')) ?><?php if (site('pied_arrete')): ?><br><?= h(site('pied_arrete')) ?><?php endif; ?></p>
      <?php if (site('pied_activites')): ?><p><?= h(site('pied_activites')) ?></p><?php endif; ?></div>
    <div><h4>Navigation</h4><ul>
      <?php foreach (pages_liste('pied') as $fp): ?><li><a href="<?= h(lien_site(url_page($fp), $base)) ?>"><?= h($fp['titre_menu']) ?></a></li><?php endforeach; ?></ul></div>
    <div><h4>Nous joindre</h4><ul>
      <li><a href="mailto:<?= h(mail_cga()) ?>"><?= h(mail_cga()) ?></a></li>
      <?php foreach (agences() as $fv => $fa): $ft = array_values(array_filter((array)$fa['tels'])); if (!$ft) continue; ?><li><?= h($fv) ?> : <?php foreach ($ft as $fi => $t): ?><?= $fi ? ' / ' : '' ?><a href="<?= h(tel_href($t)) ?>"><?= h($t) ?></a><?php endforeach; ?></li><?php endforeach; ?>
      <?php if (site('pied_mention')): ?><li><?= h(site('pied_mention')) ?></li><?php endif; ?>
      <?php if ($reseaux): ?><li class="reseaux"><?php foreach ($reseaux as $rn => $ru): ?><a href="<?= h($ru) ?>" target="_blank" rel="noopener noreferrer"><?= h($rn) ?></a><?php endforeach; ?></li><?php endif; ?></ul></div>
  </div>
  <p class="bas">© <?= date('Y') ?> <?= h(site('marque')) ?>. Tous droits réservés.</p>
</div></footer>
<?php if (empty($sansFlottant)): ?>
<?php if (site('whatsapp_actif') && $wa): ?><a class="wa" href="https://wa.me/<?= h($wa) ?>?text=<?= h(rawurlencode((string)site('whatsapp_message'))) ?>" aria-label="Nous écrire sur WhatsApp">WhatsApp</a><?php endif; ?>
<?php if (!empty($fl['actif'])): ?><aside class="flottant" aria-label="<?= h(strip_tags((string)($fl['gros'] ?? ''))) ?>">
  <strong><?= h($fl['gros'] ?? '') ?></strong><span><?= h($fl['texte'] ?? '') ?></span>
  <?php if (!empty($fl['bouton'])): ?><a href="<?= h(lien_site((string)($fl['lien'] ?? 'rendez-vous.php'), $base)) ?>"><?= h($fl['bouton']) ?></a><?php endif; ?>
</aside><?php endif; ?>
<?php endif; ?>
<script>(function(){var b=document.querySelector('.burger'),n=document.getElementById('menu');if(!b||!n)return;b.addEventListener('click',function(){var o=n.classList.toggle('ouvert');b.setAttribute('aria-expanded',o)});n.addEventListener('click',function(e){if(e.target.tagName==='A'){n.classList.remove('ouvert');b.setAttribute('aria-expanded','false')}})})();</script>
<?php if (!empty($admin_js)): foreach ((array)$admin_js as $js): ?><script src="<?= $base ?>assets/<?= h($js) ?>?v=2"></script><?php endforeach; endif; ?>
</body></html>
