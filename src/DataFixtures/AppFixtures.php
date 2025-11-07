<?php

namespace App\DataFixtures;

use App\Entity\Ecurie;
use App\Entity\Moteur;
use App\Entity\Pilote;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        // Création des utilisateurs
        $admin = new User();
        $admin->setUsername('admin');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);

        $user = new User();
        $user->setUsername('user');
        $user->setRoles(['ROLE_USER']);
        $user->setPassword($this->passwordHasher->hashPassword($user, 'user123'));
        $manager->persist($user);

        // Création des moteurs
        $moteurMercedes = new Moteur();
        $moteurMercedes->setMarque('Mercedes-AMG');
        $manager->persist($moteurMercedes);

        $moteurFerrari = new Moteur();
        $moteurFerrari->setMarque('Ferrari');
        $manager->persist($moteurFerrari);

        $moteurHonda = new Moteur();
        $moteurHonda->setMarque('Honda RBPT');
        $manager->persist($moteurHonda);

        $moteurRenault = new Moteur();
        $moteurRenault->setMarque('Renault E-Tech');
        $manager->persist($moteurRenault);

        // Création des écuries
        $ecurieMercedes = new Ecurie();
        $ecurieMercedes->setNom('Mercedes-AMG Petronas F1 Team');
        $ecurieMercedes->setMoteur($moteurMercedes);
        $manager->persist($ecurieMercedes);

        $ecurieFerrari = new Ecurie();
        $ecurieFerrari->setNom('Scuderia Ferrari');
        $ecurieFerrari->setMoteur($moteurFerrari);
        $manager->persist($ecurieFerrari);

        $ecurieRedBull = new Ecurie();
        $ecurieRedBull->setNom('Oracle Red Bull Racing');
        $ecurieRedBull->setMoteur($moteurHonda);
        $manager->persist($ecurieRedBull);

        $ecurieAlpine = new Ecurie();
        $ecurieAlpine->setNom('BWT Alpine F1 Team');
        $ecurieAlpine->setMoteur($moteurRenault);
        $manager->persist($ecurieAlpine);

        // Pilotes Mercedes
        $hamilton = new Pilote();
        $hamilton->setPrenom('Lewis');
        $hamilton->setNom('Hamilton');
        $hamilton->setPointsLicence(12);
        $hamilton->setDateDebutF1(new \DateTime('2007-03-18'));
        $hamilton->setStatut(Pilote::STATUT_TITULAIRE);
        $hamilton->setEcurie($ecurieMercedes);
        $manager->persist($hamilton);

        $russell = new Pilote();
        $russell->setPrenom('George');
        $russell->setNom('Russell');
        $russell->setPointsLicence(12);
        $russell->setDateDebutF1(new \DateTime('2019-03-17'));
        $russell->setStatut(Pilote::STATUT_TITULAIRE);
        $russell->setEcurie($ecurieMercedes);
        $manager->persist($russell);

        $antonelli = new Pilote();
        $antonelli->setPrenom('Andrea Kimi');
        $antonelli->setNom('Antonelli');
        $antonelli->setPointsLicence(12);
        $antonelli->setDateDebutF1(new \DateTime('2024-08-30'));
        $antonelli->setStatut(Pilote::STATUT_RESERVISTE);
        $antonelli->setEcurie($ecurieMercedes);
        $manager->persist($antonelli);

        // Pilotes Ferrari
        $leclerc = new Pilote();
        $leclerc->setPrenom('Charles');
        $leclerc->setNom('Leclerc');
        $leclerc->setPointsLicence(10);
        $leclerc->setDateDebutF1(new \DateTime('2018-03-25'));
        $leclerc->setStatut(Pilote::STATUT_TITULAIRE);
        $leclerc->setEcurie($ecurieFerrari);
        $manager->persist($leclerc);

        $sainz = new Pilote();
        $sainz->setPrenom('Carlos');
        $sainz->setNom('Sainz Jr.');
        $sainz->setPointsLicence(11);
        $sainz->setDateDebutF1(new \DateTime('2015-03-15'));
        $sainz->setStatut(Pilote::STATUT_TITULAIRE);
        $sainz->setEcurie($ecurieFerrari);
        $manager->persist($sainz);

        $bearman = new Pilote();
        $bearman->setPrenom('Oliver');
        $bearman->setNom('Bearman');
        $bearman->setPointsLicence(12);
        $bearman->setDateDebutF1(new \DateTime('2024-03-09'));
        $bearman->setStatut(Pilote::STATUT_RESERVISTE);
        $bearman->setEcurie($ecurieFerrari);
        $manager->persist($bearman);

        // Pilotes Red Bull
        $verstappen = new Pilote();
        $verstappen->setPrenom('Max');
        $verstappen->setNom('Verstappen');
        $verstappen->setPointsLicence(8);
        $verstappen->setDateDebutF1(new \DateTime('2015-03-15'));
        $verstappen->setStatut(Pilote::STATUT_TITULAIRE);
        $verstappen->setEcurie($ecurieRedBull);
        $manager->persist($verstappen);

        $perez = new Pilote();
        $perez->setPrenom('Sergio');
        $perez->setNom('Pérez');
        $perez->setPointsLicence(9);
        $perez->setDateDebutF1(new \DateTime('2011-03-27'));
        $perez->setStatut(Pilote::STATUT_TITULAIRE);
        $perez->setEcurie($ecurieRedBull);
        $manager->persist($perez);

        $lawson = new Pilote();
        $lawson->setPrenom('Liam');
        $lawson->setNom('Lawson');
        $lawson->setPointsLicence(12);
        $lawson->setDateDebutF1(new \DateTime('2023-09-17'));
        $lawson->setStatut(Pilote::STATUT_RESERVISTE);
        $lawson->setEcurie($ecurieRedBull);
        $manager->persist($lawson);

        // Pilotes Alpine
        $gasly = new Pilote();
        $gasly->setPrenom('Pierre');
        $gasly->setNom('Gasly');
        $gasly->setPointsLicence(10);
        $gasly->setDateDebutF1(new \DateTime('2017-10-01'));
        $gasly->setStatut(Pilote::STATUT_TITULAIRE);
        $gasly->setEcurie($ecurieAlpine);
        $manager->persist($gasly);

        $ocon = new Pilote();
        $ocon->setPrenom('Esteban');
        $ocon->setNom('Ocon');
        $ocon->setPointsLicence(11);
        $ocon->setDateDebutF1(new \DateTime('2016-08-28'));
        $ocon->setStatut(Pilote::STATUT_TITULAIRE);
        $ocon->setEcurie($ecurieAlpine);
        $manager->persist($ocon);

        $doohan = new Pilote();
        $doohan->setPrenom('Jack');
        $doohan->setNom('Doohan');
        $doohan->setPointsLicence(12);
        $doohan->setDateDebutF1(new \DateTime('2024-11-24'));
        $doohan->setStatut(Pilote::STATUT_RESERVISTE);
        $doohan->setEcurie($ecurieAlpine);
        $manager->persist($doohan);

        $manager->flush();
    }
}
