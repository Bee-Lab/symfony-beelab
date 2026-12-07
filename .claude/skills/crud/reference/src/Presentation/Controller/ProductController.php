<?php

namespace Presentation\Controller;

use Application\Command\Product as Command;
use Application\Query\Product as Query;
use Presentation\Form\Product as Form;
use PUGX\FilterBundle\Filter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/products', name: 'product_')]
final class ProductController extends AbstractController
{
    #[Route('', name: 'list', methods: self::GET)]
    public function list(Filter $filter, #[MapQueryParameter] int $page = 1): Response
    {
        if ($filter->saveFilter(Form\FilterType::class, 'product')) {
            return $this->redirectToRoute('product_list');
        }
        $pagination = $this->queryBus->ask(new Query\SearchQuery($filter->filter('product'), $page));

        return $this->render('product/list.html.twig', [
            'form' => $filter->getFormView('product'),
            'pagination' => $pagination,
        ]);
    }

    #[Route('/create', name: 'create', methods: self::POST)]
    public function create(Request $request): Response
    {
        $command = new Command\CreateCommand();
        $form = $this->createForm(Form\CreateType::class, $command)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            return $this->redirectToRoute('product_list');
        }

        return $this->render('product/create.html.twig', ['form' => $form]);
    }

    #[Route('/{id}', name: 'view', methods: self::GET)]
    public function view(string $id): Response
    {
        $product = $this->queryBus->ask(new Query\GetQuery($id));

        return $this->render('product/view.html.twig', ['product' => $product]);
    }

    #[Route('/{id}/update', name: 'update', methods: self::PUT)]
    public function update(string $id, Request $request): Response
    {
        $product = $this->queryBus->ask(new Query\GetQuery($id));
        $command = new Command\UpdateCommand($product);
        $form = $this->createForm(Form\UpdateType::class, $command)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            return $this->redirectToRoute('product_list');
        }

        return $this->render('product/update.html.twig', ['product' => $product, 'form' => $form]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: self::DELETE)]
    public function remove(string $id, Request $request): Response
    {
        $product = $this->queryBus->ask(new Query\GetQuery($id));
        $command = new Command\RemoveCommand($product);
        $form = $this->createForm(Form\RemoveType::class, $command)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            return $this->redirectToRoute('product_list');
        }

        return $this->render('product/remove.html.twig', ['product' => $product, 'form' => $form]);
    }
}
