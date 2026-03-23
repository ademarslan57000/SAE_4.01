<link rel="stylesheet" type="text/css" href="public/css/s_crea_salle.css">

<div class="titrecontenu">Création salle (nouvelle méthode)</div>

<div class="contenu">
    <form action="index.php?p=config_salle" method="post">
        <table class="form-table">
            <tr>
                <td><label for="nomSalle">Nom de la salle :</label></td>
                <td><input type="text" id="nomSalle" name="nomSalle" required></td>
            </tr>
            <tr>
                <td><label for="rangSalle">Nombre de rangs (Y) :</label></td>
                <td><input type="number" id="rangSalle" name="rangSalle" min="1" max="20" required></td>
            </tr>
            <tr>
                <td><label for="colSalle">Nombre de colonnes (X) :</label></td>
                <td><input type="number" id="colSalle" name="colSalle" min="1" max="20" required></td>
            </tr>
            <tr>
                <td><label for="batSalle">Bâtiment :</label></td>
                <td>
                    <select id="batSalle" name="batSalle" required>
                        <?php foreach ($listeBatiment as $bat): ?>
                            <option value="<?= $bat['id_bat'] ?>">
                                <?= htmlspecialchars($bat['nom_bat']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr id="dptRow" style="display: none;">
                <td><label for="dptSalle">Département :</label></td>
                <td>
                    <select id="dptSalle" name="dptSalle">
                        <?php foreach ($listeDepartement as $dpt): ?>
                            <option value="<?= $dpt['id_dpt'] ?>">
                                <?= htmlspecialchars($dpt['nom_dpt']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <td><label for="etageSalle">Étage :</label></td>
                <td><input type="number" id="etageSalle" name="etageSalle" required></td>
            </tr>
        </table>
        <br>
        <button type="submit">Suivant</button>
    </form>

    <br><br><br>
    <center>
        <a href="index.php?p=gest_salle"><button type="button">Annuler</button></a>
    </center>
</div>

<script>
    document.getElementById('batSalle').addEventListener('change', function () {
        const dptRow = document.getElementById('dptRow');
        if (this.value == '3') {
            dptRow.style.display = 'table-row';
            document.getElementById('dptSalle').required = true;
        } else {
            dptRow.style.display = 'none';
            document.getElementById('dptSalle').required = false;
        }
    });
</script>