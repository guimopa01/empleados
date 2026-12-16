<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Empleado;
use App\Form\EmpleadoFormType;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\Filesystem\Filesystem;
final class EmpleadoController extends AbstractController
{
    #[Route('/', name: 'index')]
    public function index(ManagerRegistry $doctrine): Response
    {
        $repository = $doctrine->getRepository(Empleado::class);
        $empleados = $repository->findAll();
        return $this->render('empleado/index.html.twig',array('empleados' => $empleados));
    }


#[Route('/empleado/nuevo', name: 'nuevo')]

public function nuevo(ManagerRegistry $doctrine, Request $request, SluggerInterface $slugger): Response

{

    $empleado = new Empleado();
    $formulario = $this->createForm(EmpleadoFormType::class, $empleado);
    $formulario->handleRequest($request);

    if ($formulario->isSubmitted() && $formulario->isValid()) {
            $file = $formulario->get('foto')->getData();
            if ($file) {
                $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                // El Slugger hace que el nombre del archivo sea seguro en cuanto a 
                // caracteres especiales como espacios o acentos
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$file->guessExtension();

                // El servidor almacena el archivo en un directorio temporal y
                // debemos moverlo a su ubicación definitiva, dentro de una ruta que
                // hemos definido en los parámetros de configuración (services.yaml)
                // y que debe existir previamente dentro de la carpeta `public` proyecto
                try {

                    // Primero lo movemos al directorio de imágenes
                    $file->move(
                        $this->getParameter('images_directory'), $newFilename
                    );
                    $filesystem = new Filesystem();

                } catch (FileException $e) {
                    return new Response("Error al subir el archivo: " . $e->getMessage());
                }

                // asignamos el nombre del archivo, que se llama `file`, a la entidad Image
                $empleado->setFoto($newFilename);
            }
        $empleado = $formulario->getData();
        $entityManager = $doctrine->getManager();
        $entityManager->persist($empleado);
        $entityManager->flush();
        return $this->redirectToRoute('ficha_empleado', ["id" => $empleado->getId()]);

    }

    return $this->render('empleado/nuevo.html.twig', array('formulario' => $formulario->createView()));

}

#[Route('/empleado/{id}', name:'ficha_empleado')]
public function ficha_empleado(ManagerRegistry $doctrine, $id)
{
    $entityManager = $doctrine->getManager();
    $empleado = $entityManager->find(Empleado::class, $id);

    if (!$empleado) {
        throw $this->createNotFoundException('Empleado ' . $id . ' no encontrado');
    }        
    return $this->render('empleado/ficha.html.twig', array('empleado' => $empleado));
}

}
