<?php
$base = $base ?? '';
$reseaux = array_filter((array)site('reseaux'), function ($u) { return $u && preg_match('#^https?://#i', (string)$u); });
$fl = (array)site('flottant'); $wa = preg_replace('/[^0-9]/', '', (string)site('whatsapp'));
$logoPied = (string)(site('logo') ?: 'assets/logo-cga-ndp.jpg');
?></main>
<footer class="pied"><div class="wrap">
  <div class="pied-in">
    <div class="pied-marque">
      <a class="pied-logo" href="<?= h($base) ?>index.php"><img src="<?= h($base . $logoPied) ?>" alt="<?= h(site('marque')) ?>" loading="lazy" width="170" height="55"></a>
      <p><?= h(site('pied_presentation')) ?></p>
      <?php if (site('pied_arrete')): ?><div class="pied-agrement"><?= ico('bouclier') ?><div><b>Centre agréé MINFI</b><span><?= h(site('pied_arrete')) ?></span></div></div><?php endif; ?>
    </div>
    <nav aria-label="Navigation du pied de page"><h4>Navigation</h4><ul>
      <?php foreach (pages_liste('pied') as $fp): ?><li><a href="<?= h(lien_site(url_page($fp), $base)) ?>"><?= h($fp['titre_menu']) ?></a></li><?php endforeach; ?></ul></nav>
    <nav aria-label="Nos services"><h4>Nos services</h4><ul>
      <?php foreach (array_slice(services_menu(), 0, 6) as $fs): ?><li><a href="<?= h($base) ?>service.php?s=<?= h(rawurlencode($fs['slug'])) ?>"><?= h($fs['titre']) ?></a></li><?php endforeach; ?></ul></nav>
    <div class="pied-contact"><h4>Nous joindre</h4>
      <a class="pied-mail" href="mailto:<?= h(mail_cga()) ?>"><?= ico('mail') ?><?= h(mail_cga()) ?></a>
      <?php foreach (agences() as $fv => $fa): $ft = array_values(array_filter((array)$fa['tels'])); ?>
      <div class="pied-agence"><b><?= h($fv) ?></b><?php if (!empty($fa['adresse'])): ?><span class="pied-adr"><?= ico('pin') ?><span><?= h($fa['adresse']) ?></span></span><?php endif; ?><?php foreach ($ft as $t): ?><a class="pied-tel" href="<?= h(tel_href($t)) ?>"><?= ico('phone') ?><?= h($t) ?></a><?php endforeach; ?></div>
      <?php endforeach; ?>
      <?php if ($reseaux): ?><div class="pied-social"><span>Suivez-nous</span><ul class="reseaux"><?php foreach ($reseaux as $rn => $ru): $ic = strtolower((string)$rn); ?><li><a href="<?= h($ru) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= h($rn) ?>" title="<?= h($rn) ?>"><?= ico(in_array($ic, ['facebook', 'linkedin', 'instagram', 'youtube', 'tiktok'], true) ? $ic : 'lien') ?></a></li><?php endforeach; ?></ul></div><?php endif; ?>
    </div>
  </div>
  <?php if (site('pied_activites')): ?><p class="pied-activites"><?= h(site('pied_activites')) ?></p><?php endif; ?>
  <div class="pied-bas"><p>© <?= date('Y') ?> <?= h(site('marque')) ?>. Tous droits réservés.</p><?php if (site('pied_mention')): ?><p><?= h(site('pied_mention')) ?></p><?php endif; ?></div>
</div></footer>
<?php if (empty($sansFlottant)): ?>
<?php if (site('whatsapp_actif') && $wa): ?><a class="wa" href="https://wa.me/<?= h($wa) ?>?text=<?= h(rawurlencode((string)site('whatsapp_message'))) ?>" aria-label="Nous écrire sur WhatsApp"><?= ico('whatsapp') ?><span>WhatsApp</span></a><?php endif; ?>
<?php if (!empty($fl['actif'])): ?><aside class="flottant" aria-label="<?= h(strip_tags((string)($fl['gros'] ?? ''))) ?>">
  <strong><?= h($fl['gros'] ?? '') ?></strong><span><?= h($fl['texte'] ?? '') ?></span>
  <?php if (!empty($fl['bouton'])): ?><a href="<?= h(lien_site((string)($fl['lien'] ?? 'rendez-vous.php'), $base)) ?>"><?= h($fl['bouton']) ?></a><?php endif; ?>
</aside><?php endif; ?>
<?php endif; ?>
<?php if (!empty($admin_js)): foreach ((array)$admin_js as $js): ?><script src="<?= $base ?>assets/<?= h($js) ?>?v=2"></script><?php endforeach; endif; ?>
</body></html>
